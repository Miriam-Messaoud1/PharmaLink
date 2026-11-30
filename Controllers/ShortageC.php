<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Shortage.php';
require_once __DIR__ . '/AuditC.php';

class ShortageC
{
    const MAX_QTY = 1000000;
    const MAX_NOTE = 500;

    // the JOIN : shortage_report - product - organization - membership - user (who reported it)
    // + a sub-query : units of this product still available (not expired) in the OTHER organizations
    private function baseSelect(): string
    {
        return "SELECT sr.id, sr.product_id, sr.organization_id, sr.reported_by, sr.quantity_needed, sr.note, sr.status,
                       sr.created_at, sr.resolved_at,
                       p.name AS product, p.dosage, o.name AS organization, u.full_name AS reporter,
                       (SELECT COALESCE(SUM(s2.quantity), 0) FROM stock s2
                          INNER JOIN batch b2 ON b2.id = s2.batch_id
                          WHERE b2.product_id = sr.product_id AND s2.organization_id <> sr.organization_id
                            AND b2.expiry_date >= CURDATE()) AS available_elsewhere
                FROM shortage_report sr
                INNER JOIN product p      ON p.id = sr.product_id
                INNER JOIN organization o ON o.id = sr.organization_id
                INNER JOIN membership m   ON m.id = sr.reported_by
                INNER JOIN `user` u       ON u.id = m.user_id";
    }

    // ---------- READ ----------
    // filters : org_id, status (open|resolved), q
    public function listReports(array $f = [])
    {
        $sql = $this->baseSelect() . " WHERE 1 = 1";
        $params = [];
        if (!empty($f['org_id'])) { $sql .= " AND sr.organization_id = :org"; $params['org'] = (int) $f['org_id']; }
        if (!empty($f['status'])) { $sql .= " AND sr.status = :st"; $params['st'] = $f['status']; }
        if (!empty($f['q'])) {
            $sql .= " AND (p.name LIKE :q OR o.name LIKE :q OR sr.note LIKE :q OR u.full_name LIKE :q)";
            $params['q'] = '%' . $f['q'] . '%';
        }
        $sql .= " ORDER BY (sr.status = 'open') DESC, sr.created_at DESC, sr.id DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // $orgScope : organization of the logged user (front office), null = administrator
    public function getReportById($id, $orgScope = null)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare($this->baseSelect() . " WHERE sr.id = :id");
            $query->execute(['id' => $id]);
            $row = $query->fetch();
            if ($row && $orgScope !== null && (int) $row['organization_id'] !== (int) $orgScope) { return false; }
            return $row;
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function stats($orgId = null): array
    {
        $db = config::getConnexion();
        $sql = "SELECT COUNT(*) AS total, COALESCE(SUM(status = 'open'), 0) AS open_count, COALESCE(SUM(status = 'resolved'), 0) AS resolved_count FROM shortage_report";
        $params = [];
        if ($orgId) { $sql .= " WHERE organization_id = :o"; $params['o'] = $orgId; }
        $q = $db->prepare($sql);
        $q->execute($params);
        $r = $q->fetch();
        return ['total' => (int) $r['total'], 'open' => (int) $r['open_count'], 'resolved' => (int) $r['resolved_count']];
    }

    public function listProducts()
    {
        $db = config::getConnexion();
        return $db->query("SELECT id, name, dosage FROM product WHERE is_active = 1 ORDER BY name")->fetchAll();
    }

    public function openReportExists($productId, $orgId, $excludeId = 0): bool
    {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT COUNT(*) FROM shortage_report WHERE product_id = :p AND organization_id = :o AND status = 'open' AND id <> :id");
        $q->execute(['p' => $productId, 'o' => $orgId, 'id' => $excludeId]);
        return (int) $q->fetchColumn() > 0;
    }

    // ---------- CREATE ----------
    public function addReport(Shortage $s, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("INSERT INTO shortage_report (product_id, organization_id, reported_by, quantity_needed, note, status)
                          VALUES (:p, :o, :m, :q, :n, 'open')")
               ->execute(['p' => $s->getProductId(), 'o' => $s->getOrganizationId(), 'm' => $s->getReportedBy(),
                          'q' => $s->getQuantityNeeded(), 'n' => $s->getNote()]);
            $id = (int) $db->lastInsertId();
            AuditC::log($db, $membershipId, 'create', 'shortage_report', $id, null, $s->getQuantityNeeded());
            $db->commit();
            return $id;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- UPDATE : quantity and note (the product never changes) ----------
    // front office : only OPEN reports of my organization. Returns ['ok' => bool, 'error' => ...]
    public function updateReport(Shortage $s, $membershipId, $orgScope = null)
    {
        $row = $this->getReportById($s->getId(), $orgScope);
        if (!$row) { return ['ok' => false, 'error' => 'Report not found.']; }
        if ($orgScope !== null && $row['status'] !== 'open') { return ['ok' => false, 'error' => 'A resolved report is history and can no longer be edited.']; }
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("UPDATE shortage_report SET quantity_needed = :q, note = :n WHERE id = :id")
               ->execute(['q' => $s->getQuantityNeeded(), 'n' => $s->getNote(), 'id' => $s->getId()]);
            AuditC::log($db, $membershipId, 'update', 'shortage_report', $s->getId(), $row['quantity_needed'], $s->getQuantityNeeded());
            $db->commit();
            return ['ok' => true];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- RESOLVE / REOPEN (central pharmacy only) ----------
    public function setStatus($id, $status, $membershipId)
    {
        if (!in_array($status, ['open', 'resolved'], true)) { return ['ok' => false, 'error' => 'Invalid status.']; }
        $row = $this->getReportById($id);
        if (!$row) { return ['ok' => false, 'error' => 'Report not found.']; }
        if ($status === 'open' && $this->openReportExists($row['product_id'], $row['organization_id'], $id)) {
            return ['ok' => false, 'error' => 'Another open report already exists for this product and organization.'];
        }
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("UPDATE shortage_report SET status = :s, resolved_at = " . ($status === 'resolved' ? "NOW()" : "NULL") . " WHERE id = :id")
               ->execute(['s' => $status, 'id' => $id]);
            AuditC::log($db, $membershipId, $status === 'resolved' ? 'resolve' : 'reopen', 'shortage_report', $id, $row['status'], $status);
            $db->commit();
            return ['ok' => true];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- DELETE ----------
    // front office : only OPEN reports of my organization. The administrator can delete any report.
    public function deleteReport($id, $membershipId, $orgScope = null)
    {
        $row = $this->getReportById($id, $orgScope);
        if (!$row) { return ['ok' => false, 'error' => 'Report not found.']; }
        if ($orgScope !== null && $row['status'] !== 'open') { return ['ok' => false, 'error' => 'A resolved report is history and cannot be deleted.']; }
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("DELETE FROM shortage_report WHERE id = :id")->execute(['id' => $id]);
            AuditC::log($db, $membershipId, 'delete', 'shortage_report', $id, $row['status'], null);
            $db->commit();
            return ['ok' => true];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- ADVANCED RULE : automatic resolution ----------
    // Called by StockC when stock of a product goes UP. If the organization now holds (non-expired) at least
    // the quantity it asked for, its open report is closed automatically. Runs on the caller's connection and transaction.
    public function autoResolve(PDO $db, $productId, $orgId, $membershipId): bool
    {
        $q = $db->prepare("SELECT id, quantity_needed FROM shortage_report
                           WHERE product_id = :p AND organization_id = :o AND status = 'open' FOR UPDATE");
        $q->execute(['p' => $productId, 'o' => $orgId]);
        $report = $q->fetch();
        if (!$report) { return false; }
        $a = $db->prepare("SELECT COALESCE(SUM(s.quantity), 0) FROM stock s INNER JOIN batch b ON b.id = s.batch_id
                           WHERE b.product_id = :p AND s.organization_id = :o AND b.expiry_date >= CURDATE()");
        $a->execute(['p' => $productId, 'o' => $orgId]);
        $needed = max(1, (int) ($report['quantity_needed'] ?? 1));
        if ((int) $a->fetchColumn() < $needed) { return false; }
        $db->prepare("UPDATE shortage_report SET status = 'resolved', resolved_at = NOW() WHERE id = :id")->execute(['id' => $report['id']]);
        AuditC::log($db, $membershipId, 'auto_resolve', 'shortage_report', $report['id'], 'open', 'resolved');
        return true;
    }

    // ---------- SERVER-SIDE VALIDATION ----------
    public function validate(array $d, int $orgId, int $excludeId = 0, bool $isNew = true): array
    {
        $errors = [];
        $db = config::getConnexion();
        if ($isNew) {
            $productId = (int) ($d['product_id'] ?? 0);
            $q = $db->prepare("SELECT COUNT(*) FROM product WHERE id = :id AND is_active = 1");
            $q->execute(['id' => $productId]);
            if (!$productId || (int) $q->fetchColumn() === 0) { $errors[] = 'Choose a valid product.'; }
            elseif ($orgId && $this->openReportExists($productId, $orgId)) { $errors[] = 'This organization already has an open shortage report for this product.'; }
        }
        $qty = trim((string) ($d['quantity_needed'] ?? ''));
        if ($qty !== '' && (!ctype_digit($qty) || (int) $qty < 1 || (int) $qty > self::MAX_QTY)) {
            $errors[] = 'Quantity needed must be a whole number between 1 and ' . self::MAX_QTY . ' (or empty).';
        }
        if (mb_strlen(trim((string) ($d['note'] ?? ''))) > self::MAX_NOTE) { $errors[] = 'The note is too long (' . self::MAX_NOTE . ' characters max).'; }
        return $errors;
    }
}
