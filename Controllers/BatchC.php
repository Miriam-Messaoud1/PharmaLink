<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Batch.php';
require_once __DIR__ . '/AuditC.php';

class BatchC
{
    // ---------- READ (JOIN batch - product, LEFT JOIN stock for the total held) ----------
    public function listBatches(string $q = '', string $status = '', int $productId = 0, int $orgId = 0)
    {
        $sql = "SELECT b.id, b.product_id, b.batch_number, b.manufacture_date, b.expiry_date,
                       p.name AS product, p.generic_name, p.dosage,
                       COALESCE(SUM(s.quantity), 0) AS total_qty, COUNT(s.id) AS holders,
                       DATEDIFF(b.expiry_date, CURDATE()) AS days_left
                FROM batch b
                INNER JOIN product p ON p.id = b.product_id
                LEFT JOIN stock s    ON s.batch_id = b.id" . ($orgId > 0 ? " AND s.organization_id = :org" : "") . "
                WHERE 1 = 1";
        $params = [];
        if ($orgId > 0) { $params['org'] = $orgId; }   // front office : only the quantities of the logged organization
        if ($q !== '') { $sql .= " AND (p.name LIKE :q OR p.generic_name LIKE :q OR b.batch_number LIKE :q)"; $params['q'] = '%' . $q . '%'; }
        if ($productId > 0) { $sql .= " AND b.product_id = :p"; $params['p'] = $productId; }
        if ($status === 'expired')  { $sql .= " AND b.expiry_date < CURDATE()"; }
        if ($status === 'expiring') { $sql .= " AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)"; }
        if ($status === 'ok')       { $sql .= " AND b.expiry_date > DATE_ADD(CURDATE(), INTERVAL 90 DAY)"; }
        $sql .= " GROUP BY b.id, p.name, p.generic_name, p.dosage ORDER BY b.expiry_date ASC, p.name";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getBatchById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT b.*, p.name AS product FROM batch b INNER JOIN product p ON p.id = b.product_id WHERE b.id = :id");
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // products offered in the "add batch" form (read only : the Catalog module owns PRODUCT)
    public function listProducts()
    {
        $db = config::getConnexion();
        try {
            return $db->query("SELECT id, name, dosage FROM product WHERE is_active = 1 ORDER BY name")->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function batchNumberExists($productId, $number, $excludeId = 0): bool
    {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT COUNT(*) FROM batch WHERE product_id = :p AND batch_number = :n AND id <> :id");
        $q->execute(['p' => $productId, 'n' => $number, 'id' => $excludeId]);
        return (int) $q->fetchColumn() > 0;
    }

    // ---------- CREATE ----------
    public function addBatch(Batch $b, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("INSERT INTO batch (product_id, batch_number, manufacture_date, expiry_date) VALUES (:p, :n, :m, :e)")
               ->execute(['p' => $b->getProductId(), 'n' => $b->getBatchNumber(), 'm' => $b->getManufactureDate(), 'e' => $b->getExpiryDate()]);
            $id = (int) $db->lastInsertId();
            AuditC::log($db, $membershipId, 'create', 'batch', $id, null, $b->getBatchNumber());
            $db->commit();
            return $id;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- UPDATE : number and dates only (a batch never changes product) ----------
    // returns true, or a string explaining why it is refused
    public function updateBatch(Batch $b, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $c = $db->prepare("SELECT COUNT(*) FROM order_line WHERE batch_id = :id");
            $c->execute(['id' => $b->getId()]);
            if ((int) $c->fetchColumn() > 0) { return 'This batch was already shipped in an order: its number and dates can no longer change (traceability).'; }
            $db->beginTransaction();
            $old = $db->prepare("SELECT batch_number FROM batch WHERE id = :id");
            $old->execute(['id' => $b->getId()]);
            $before = $old->fetchColumn();
            $db->prepare("UPDATE batch SET batch_number = :n, manufacture_date = :m, expiry_date = :e WHERE id = :id")
               ->execute(['n' => $b->getBatchNumber(), 'm' => $b->getManufactureDate(), 'e' => $b->getExpiryDate(), 'id' => $b->getId()]);
            AuditC::log($db, $membershipId, 'update', 'batch', $b->getId(), $before, $b->getBatchNumber());
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            if ($e->getCode() === '23000') { return 'This batch number already exists for this product.'; }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- DELETE ----------
    // returns true, or a string explaining why it is refused
    public function deleteBatch($id, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $b = $this->getBatchById($id);
            if (!$b) { return 'Batch not found.'; }
            $s = $db->prepare("SELECT COUNT(*) FROM stock WHERE batch_id = :id");
            $s->execute(['id' => $id]);
            if ((int) $s->fetchColumn() > 0) { return 'This batch is still held in stock. Remove its stock rows first.'; }
            $o = $db->prepare("SELECT COUNT(*) FROM order_line WHERE batch_id = :id");
            $o->execute(['id' => $id]);
            if ((int) $o->fetchColumn() > 0) { return 'This batch appears in orders and cannot be deleted (traceability).'; }
            $db->beginTransaction();
            $db->prepare("DELETE FROM batch WHERE id = :id")->execute(['id' => $id]);
            AuditC::log($db, $membershipId, 'delete', 'batch', $id, $b['batch_number'], null);
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            if ($e->getCode() === '23000') { return 'This batch is referenced by other records and cannot be deleted.'; }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- SERVER-SIDE VALIDATION ----------
    public function validate(array $d, int $excludeId = 0, bool $isNew = true): array
    {
        $errors = [];
        $db = config::getConnexion();
        $productId = (int) ($d['product_id'] ?? 0);
        if ($isNew) {
            $q = $db->prepare("SELECT COUNT(*) FROM product WHERE id = :id AND is_active = 1");
            $q->execute(['id' => $productId]);
            if (!$productId || (int) $q->fetchColumn() === 0) { $errors[] = 'Choose a valid product.'; }
        }
        $number = trim($d['batch_number'] ?? '');
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9\-\/]{1,59}$/', $number)) {
            $errors[] = 'Batch number: 2 to 60 characters (letters, digits, - and /, no spaces).';
        } elseif ($productId && $this->batchNumberExists($productId, $number, $excludeId)) {
            $errors[] = 'This batch number already exists for this product.';
        }
        $man = $d['manufacture_date'] ?? ''; $exp = $d['expiry_date'] ?? '';
        $okMan = $this->validDate($man); $okExp = $this->validDate($exp);
        if (!$okMan) { $errors[] = 'Manufacture date is not a valid date.'; }
        elseif ($man > date('Y-m-d')) { $errors[] = 'Manufacture date cannot be in the future.'; }
        if (!$okExp) { $errors[] = 'Expiry date is not a valid date.'; }
        if ($okMan && $okExp && $exp <= $man) { $errors[] = 'Expiry date must be after the manufacture date.'; }
        if ($isNew && $okExp && $exp < date('Y-m-d')) { $errors[] = 'You cannot register a batch that is already expired.'; }
        return $errors;
    }

    private function validDate($s): bool
    {
        $dt = DateTime::createFromFormat('Y-m-d', (string) $s);
        return $dt && $dt->format('Y-m-d') === $s;
    }
}
