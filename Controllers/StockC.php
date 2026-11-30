<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Stock.php';
require_once __DIR__ . '/AuditC.php';

class StockC
{
    const MAX_QTY = 1000000;

    // the common JOIN : stock - batch - product - organization - warehouse
    private function baseSelect(): string
    {
        return "SELECT s.id, s.organization_id, s.warehouse_id, s.batch_id, s.quantity, s.updated_at,
                       o.name AS organization, w.name AS warehouse,
                       b.batch_number, b.expiry_date, DATEDIFF(b.expiry_date, CURDATE()) AS days_left,
                       p.id AS product_id, p.name AS product, p.generic_name, p.dosage
                FROM stock s
                INNER JOIN organization o ON o.id = s.organization_id
                INNER JOIN batch b        ON b.id = s.batch_id
                INNER JOIN product p      ON p.id = b.product_id
                LEFT JOIN warehouse w     ON w.id = s.warehouse_id";
    }

    // ---------- READ ----------
    // filters : org_id, q, status (expired|expiring|ok), warehouse_id
    public function listStock(array $f = [])
    {
        $sql = $this->baseSelect() . " WHERE 1 = 1";
        $params = [];
        if (!empty($f['org_id'])) { $sql .= " AND s.organization_id = :org"; $params['org'] = (int) $f['org_id']; }
        if (!empty($f['warehouse_id'])) { $sql .= " AND s.warehouse_id = :wh"; $params['wh'] = (int) $f['warehouse_id']; }
        if (!empty($f['q'])) {
            $sql .= " AND (p.name LIKE :q OR p.generic_name LIKE :q OR b.batch_number LIKE :q OR w.name LIKE :q)";
            $params['q'] = '%' . $f['q'] . '%';
        }
        $st = $f['status'] ?? '';
        if ($st === 'expired')  { $sql .= " AND b.expiry_date < CURDATE()"; }
        if ($st === 'expiring') { $sql .= " AND b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY)"; }
        if ($st === 'ok')       { $sql .= " AND b.expiry_date > DATE_ADD(CURDATE(), INTERVAL 90 DAY)"; }
        $sql .= " ORDER BY b.expiry_date ASC, p.name, s.id";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // $orgScope : the organization of the logged user (front office). null = administrator (sees everything)
    public function getStockById($id, $orgScope = null)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare($this->baseSelect() . " WHERE s.id = :id");
            $query->execute(['id' => $id]);
            $row = $query->fetch();
            if ($row && $orgScope !== null && (int) $row['organization_id'] !== (int) $orgScope) { return false; }
            return $row;
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // counters for the dashboard cards
    public function stats($orgId = null): array
    {
        $db = config::getConnexion();
        $sql = "SELECT COUNT(*) AS lines_count, COALESCE(SUM(s.quantity), 0) AS units,
                       COALESCE(SUM(b.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 90 DAY) AND s.quantity > 0), 0) AS expiring,
                       COALESCE(SUM(b.expiry_date < CURDATE() AND s.quantity > 0), 0) AS expired
                FROM stock s INNER JOIN batch b ON b.id = s.batch_id";
        $params = [];
        if ($orgId) { $sql .= " WHERE s.organization_id = :o"; $params['o'] = $orgId; }
        $q = $db->prepare($sql);
        $q->execute($params);
        $r = $q->fetch();
        return ['lines' => (int) $r['lines_count'], 'units' => (int) $r['units'], 'expiring' => (int) $r['expiring'], 'expired' => (int) $r['expired']];
    }

    // read-only lookups (WAREHOUSE belongs to the Stock A module)
    public function listWarehouses($orgId = null)
    {
        $db = config::getConnexion();
        $sql = "SELECT w.id, w.name, w.city, w.organization_id, o.name AS organization
                FROM warehouse w INNER JOIN organization o ON o.id = w.organization_id";
        $params = [];
        if ($orgId) { $sql .= " WHERE w.organization_id = :o"; $params['o'] = $orgId; }
        $q = $db->prepare($sql . " ORDER BY o.name, w.name");
        $q->execute($params);
        return $q->fetchAll();
    }

    // batches that can still receive stock (not expired)
    public function listOpenBatches()
    {
        $db = config::getConnexion();
        return $db->query("SELECT b.id, b.batch_number, b.expiry_date, p.name AS product, p.dosage
                           FROM batch b INNER JOIN product p ON p.id = b.product_id
                           WHERE b.expiry_date >= CURDATE() ORDER BY p.name, b.expiry_date")->fetchAll();
    }

    public function listProducts()
    {
        $db = config::getConnexion();
        return $db->query("SELECT id, name, dosage FROM product WHERE is_active = 1 ORDER BY name")->fetchAll();
    }

    public function orgApproved($orgId): bool
    {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT status FROM organization WHERE id = :id");
        $q->execute(['id' => $orgId]);
        return $q->fetchColumn() === 'approved';
    }

    public function stockRowExists($orgId, $warehouseId, $batchId, $excludeId = 0): bool
    {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT COUNT(*) FROM stock WHERE organization_id = :o AND warehouse_id <=> :w AND batch_id = :b AND id <> :id");
        $q->execute(['o' => $orgId, 'w' => $warehouseId, 'b' => $batchId, 'id' => $excludeId]);
        return (int) $q->fetchColumn() > 0;
    }

    // ---------- CREATE ----------
    // returns ['ok' => bool, 'id' => int] or ['ok' => false, 'error' => message]
    public function addStock(Stock $s, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("INSERT INTO stock (organization_id, warehouse_id, batch_id, quantity) VALUES (:o, :w, :b, :q)")
               ->execute(['o' => $s->getOrganizationId(), 'w' => $s->getWarehouseId(), 'b' => $s->getBatchId(), 'q' => $s->getQuantity()]);
            $id = (int) $db->lastInsertId();
            AuditC::log($db, $membershipId, 'create', 'stock', $id, null, $s->getQuantity());
            if ((int) $s->getQuantity() > 0) { $this->releaseShortage($db, $s->getOrganizationId(), $s->getBatchId(), $membershipId); }
            $db->commit();
            return ['ok' => true, 'id' => $id];
        } catch (PDOException $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            if ($e->getCode() === '23000') { return ['ok' => false, 'error' => 'This batch is already in stock for this warehouse. Edit the existing row instead.']; }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- UPDATE (warehouse and quantity; the batch never changes) ----------
    public function updateStock(Stock $s, $membershipId, $orgScope = null)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $q = $db->prepare("SELECT quantity, organization_id, batch_id FROM stock WHERE id = :id FOR UPDATE");
            $q->execute(['id' => $s->getId()]);
            $old = $q->fetch();
            if (!$old || ($orgScope !== null && (int) $old['organization_id'] !== (int) $orgScope)) { $db->rollBack(); return ['ok' => false, 'error' => 'Stock row not found.']; }
            $db->prepare("UPDATE stock SET warehouse_id = :w, quantity = :q WHERE id = :id")
               ->execute(['w' => $s->getWarehouseId(), 'q' => $s->getQuantity(), 'id' => $s->getId()]);
            AuditC::log($db, $membershipId, 'update', 'stock', $s->getId(), $old['quantity'], $s->getQuantity());
            if ((int) $s->getQuantity() > (int) $old['quantity']) { $this->releaseShortage($db, $old['organization_id'], $old['batch_id'], $membershipId); }
            $db->commit();
            return ['ok' => true];
        } catch (PDOException $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            if ($e->getCode() === '23000') { return ['ok' => false, 'error' => 'This batch is already in stock for that warehouse.']; }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- DELETE : only an empty row ----------
    public function deleteStock($id, $membershipId, $orgScope = null)
    {
        $db = config::getConnexion();
        try {
            $row = $this->getStockById($id, $orgScope);
            if (!$row) { return ['ok' => false, 'error' => 'Stock row not found.']; }
            if ((int) $row['quantity'] > 0) { return ['ok' => false, 'error' => 'Quantity must be 0 before deleting a stock row. Adjust it first.']; }
            $db->beginTransaction();
            $db->prepare("DELETE FROM stock WHERE id = :id")->execute(['id' => $id]);
            AuditC::log($db, $membershipId, 'delete', 'stock', $id, $row['quantity'], null);
            $db->commit();
            return ['ok' => true];
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // stock of a product went up : close the open shortage report of that organization if the need is now covered
    private function releaseShortage($db, $orgId, $batchId, $membershipId)
    {
        require_once __DIR__ . '/ShortageC.php';
        $q = $db->prepare("SELECT product_id FROM batch WHERE id = :b");
        $q->execute(['b' => $batchId]);
        $productId = $q->fetchColumn();
        if ($productId) { (new ShortageC())->autoResolve($db, $productId, $orgId, $membershipId); }
    }

    // ---------- ACID OPERATIONS ----------
    // Adds $delta (can be negative) to one stock row. Row locked with FOR UPDATE, quantity can never go below 0.
    // Other modules (Orders, Returns) call this method instead of writing to STOCK themselves.
    // If the caller already opened a transaction, it is reused (the caller commits).
    public function adjustQuantity($stockId, int $delta, $membershipId, $orgScope = null)
    {
        $db = config::getConnexion();
        $own = !$db->inTransaction();
        try {
            if ($own) { $db->beginTransaction(); }
            $q = $db->prepare("SELECT quantity, organization_id, batch_id FROM stock WHERE id = :id FOR UPDATE");
            $q->execute(['id' => $stockId]);
            $row = $q->fetch();
            if (!$row || ($orgScope !== null && (int) $row['organization_id'] !== (int) $orgScope)) {
                if ($own) { $db->rollBack(); }
                return ['ok' => false, 'error' => 'Stock row not found.'];
            }
            $new = (int) $row['quantity'] + $delta;
            if ($new < 0) { if ($own) { $db->rollBack(); } return ['ok' => false, 'error' => 'Not enough quantity: only ' . $row['quantity'] . ' available.']; }
            if ($new > self::MAX_QTY) { if ($own) { $db->rollBack(); } return ['ok' => false, 'error' => 'Quantity too large.']; }
            $db->prepare("UPDATE stock SET quantity = :q WHERE id = :id")->execute(['q' => $new, 'id' => $stockId]);
            AuditC::log($db, $membershipId, 'adjust', 'stock', $stockId, $row['quantity'], $new);
            if ($delta > 0) { $this->releaseShortage($db, $row['organization_id'], $row['batch_id'], $membershipId); }
            if ($own) { $db->commit(); }
            return ['ok' => true, 'quantity' => $new];
        } catch (Exception $e) {
            if ($own && $db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // Moves $qty of one stock row to another warehouse of the SAME organization, atomically.
    public function transfer($stockId, $targetWarehouseId, int $qty, $membershipId, $orgScope = null)
    {
        $db = config::getConnexion();
        $own = !$db->inTransaction();
        try {
            if ($qty <= 0) { return ['ok' => false, 'error' => 'Quantity must be at least 1.']; }
            if ($own) { $db->beginTransaction(); }
            $q = $db->prepare("SELECT * FROM stock WHERE id = :id FOR UPDATE");
            $q->execute(['id' => $stockId]);
            $src = $q->fetch();
            $fail = function ($msg) use ($db, $own) { if ($own) { $db->rollBack(); } return ['ok' => false, 'error' => $msg]; };
            if (!$src || ($orgScope !== null && (int) $src['organization_id'] !== (int) $orgScope)) { return $fail('Stock row not found.'); }
            if ((int) $src['warehouse_id'] === (int) $targetWarehouseId) { return $fail('Choose a different warehouse.'); }
            $w = $db->prepare("SELECT COUNT(*) FROM warehouse WHERE id = :w AND organization_id = :o");
            $w->execute(['w' => $targetWarehouseId, 'o' => $src['organization_id']]);
            if ((int) $w->fetchColumn() === 0) { return $fail('The target warehouse must belong to the same organization.'); }
            if ($qty > (int) $src['quantity']) { return $fail('Not enough quantity: only ' . $src['quantity'] . ' available.'); }

            $t = $db->prepare("SELECT id, quantity FROM stock WHERE organization_id = :o AND warehouse_id = :w AND batch_id = :b FOR UPDATE");
            $t->execute(['o' => $src['organization_id'], 'w' => $targetWarehouseId, 'b' => $src['batch_id']]);
            $dst = $t->fetch();
            $db->prepare("UPDATE stock SET quantity = quantity - :q WHERE id = :id")->execute(['q' => $qty, 'id' => $src['id']]);
            if ($dst) {
                $db->prepare("UPDATE stock SET quantity = quantity + :q WHERE id = :id")->execute(['q' => $qty, 'id' => $dst['id']]);
                $dstId = $dst['id'];
            } else {
                $db->prepare("INSERT INTO stock (organization_id, warehouse_id, batch_id, quantity) VALUES (:o, :w, :b, :q)")
                   ->execute(['o' => $src['organization_id'], 'w' => $targetWarehouseId, 'b' => $src['batch_id'], 'q' => $qty]);
                $dstId = (int) $db->lastInsertId();
            }
            AuditC::log($db, $membershipId, 'transfer_out', 'stock', $src['id'], $src['quantity'], (int) $src['quantity'] - $qty);
            AuditC::log($db, $membershipId, 'transfer_in', 'stock', $dstId, $dst ? $dst['quantity'] : 0, ($dst ? (int) $dst['quantity'] : 0) + $qty);
            if ($own) { $db->commit(); }
            return ['ok' => true];
        } catch (Exception $e) {
            if ($own && $db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- FEFO : first expired, first out ----------
    // Preview : which batches would be used to deliver $qty of a product from an organization.
    // Expired batches are never used. Returns ['lines' => [...], 'allocated' => n, 'shortfall' => n]
    public function allocate($productId, $orgId, int $qty, $warehouseId = null, bool $lock = false)
    {
        $db = config::getConnexion();
        $sql = "SELECT s.id AS stock_id, s.batch_id, s.quantity, s.warehouse_id, w.name AS warehouse, b.batch_number, b.expiry_date
                FROM stock s INNER JOIN batch b ON b.id = s.batch_id LEFT JOIN warehouse w ON w.id = s.warehouse_id
                WHERE b.product_id = :p AND s.organization_id = :o AND s.quantity > 0 AND b.expiry_date >= CURDATE()";
        $params = ['p' => $productId, 'o' => $orgId];
        if ($warehouseId) { $sql .= " AND s.warehouse_id = :w"; $params['w'] = $warehouseId; }
        $sql .= " ORDER BY b.expiry_date ASC, s.id ASC" . ($lock ? " FOR UPDATE" : "");
        $q = $db->prepare($sql);
        $q->execute($params);
        $lines = []; $left = $qty;
        foreach ($q->fetchAll() as $r) {
            if ($left <= 0) { break; }
            $take = min($left, (int) $r['quantity']);
            $lines[] = ['stock_id' => (int) $r['stock_id'], 'batch_id' => (int) $r['batch_id'], 'batch_number' => $r['batch_number'],
                        'expiry_date' => $r['expiry_date'], 'warehouse' => $r['warehouse'], 'quantity' => $take];
            $left -= $take;
        }
        return ['lines' => $lines, 'allocated' => $qty - $left, 'shortfall' => $left];
    }

    // Allocates AND removes the quantity in ONE transaction (all batches or nothing).
    // The Orders module calls this when an order is confirmed : one ORDER_LINE per returned line.
    public function consume($productId, $orgId, int $qty, $membershipId, $warehouseId = null)
    {
        $db = config::getConnexion();
        $own = !$db->inTransaction();
        try {
            if ($qty <= 0) { return ['ok' => false, 'error' => 'Quantity must be at least 1.']; }
            if ($own) { $db->beginTransaction(); }
            $a = $this->allocate($productId, $orgId, $qty, $warehouseId, true);
            if ($a['shortfall'] > 0) {
                if ($own) { $db->rollBack(); }
                return ['ok' => false, 'error' => 'Not enough non-expired stock: ' . $a['shortfall'] . ' unit(s) missing.', 'lines' => $a['lines']];
            }
            foreach ($a['lines'] as $l) {
                $r = $this->adjustQuantity($l['stock_id'], -$l['quantity'], $membershipId, null);
                if (!$r['ok']) { if ($own) { $db->rollBack(); } return $r; }
            }
            if ($own) { $db->commit(); }
            return ['ok' => true, 'lines' => $a['lines']];
        } catch (Exception $e) {
            if ($own && $db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- SERVER-SIDE VALIDATION ----------
    // $orgId : organization of the stock row. $isNew : the batch is chosen only when creating.
    public function validate(array $d, int $orgId, int $excludeId = 0, bool $isNew = true): array
    {
        $errors = [];
        $db = config::getConnexion();
        if ($isNew) {
            $batchId = (int) ($d['batch_id'] ?? 0);
            $q = $db->prepare("SELECT expiry_date FROM batch WHERE id = :id");
            $q->execute(['id' => $batchId]);
            $exp = $q->fetchColumn();
            if (!$exp) { $errors[] = 'Choose a valid batch.'; }
            elseif ($exp < date('Y-m-d')) { $errors[] = 'This batch is expired: it cannot receive new stock.'; }
        }
        $wh = $d['warehouse_id'] ?? '';
        if ($wh !== '' && $wh !== null) {
            $q = $db->prepare("SELECT COUNT(*) FROM warehouse WHERE id = :w AND organization_id = :o");
            $q->execute(['w' => (int) $wh, 'o' => $orgId]);
            if ((int) $q->fetchColumn() === 0) { $errors[] = 'The warehouse must belong to the same organization.'; }
        }
        $qty = $d['quantity'] ?? '';
        if (!is_string($qty) || !ctype_digit($qty) || (int) $qty > self::MAX_QTY) {
            $errors[] = 'Quantity must be a whole number between 0 and ' . self::MAX_QTY . '.';
        }
        if ($isNew && !$errors) {
            $w = ($wh === '' || $wh === null) ? null : (int) $wh;
            if ($this->stockRowExists($orgId, $w, (int) $d['batch_id'], $excludeId)) { $errors[] = 'This batch is already in stock for this warehouse. Edit the existing row or adjust its quantity.'; }
        }
        if (!$isNew && !$errors) {
            $w = ($wh === '' || $wh === null) ? null : (int) $wh;
            $cur = $this->getStockById($excludeId);
            if ($cur && $this->stockRowExists($orgId, $w, (int) $cur['batch_id'], $excludeId)) { $errors[] = 'This batch is already in stock for that warehouse.'; }
        }
        return $errors;
    }
}
