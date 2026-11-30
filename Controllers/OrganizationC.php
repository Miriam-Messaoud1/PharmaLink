<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/Organization.php';

class OrganizationC
{
    // organizations a user can be attached to (approved only)
    public function listOrganizations()
    {
        $db = config::getConnexion();
        try {
            return $db->query("SELECT id, name, type FROM organization WHERE status = 'approved' ORDER BY name")->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // back office list (JOIN : number of members per organization)
    public function listAll(string $status = '', string $q = '')
    {
        $sql = "SELECT o.*, COUNT(m.id) AS members
                FROM organization o LEFT JOIN membership m ON m.organization_id = o.id
                WHERE o.type <> 'central'";
        $params = [];
        if ($status !== '') { $sql .= " AND o.status = :s"; $params['s'] = $status; }
        if ($q !== '') { $sql .= " AND (o.name LIKE :q OR o.licence_number LIKE :q OR o.city LIKE :q)"; $params['q'] = '%' . $q . '%'; }
        $sql .= " GROUP BY o.id ORDER BY o.created_at DESC, o.id DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getOrganizationById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM organization WHERE id = :id");
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // approve / suspend, and write the change in AUDIT_LOG
    public function setStatus($id, $status, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $old = $db->prepare("SELECT status FROM organization WHERE id = :id");
            $old->execute(['id' => $id]);
            $oldStatus = $old->fetchColumn();
            $up = $db->prepare("UPDATE organization SET status = :s WHERE id = :id AND type <> 'central'");
            $up->execute(['s' => $status, 'id' => $id]);
            if ($up->rowCount() > 0) {
                $db->prepare("INSERT INTO audit_log (membership_id, action, entity_type, entity_id, old_value, new_value)
                              VALUES (:m, 'set_status', 'organization', :i, :o, :n)")
                   ->execute(['m' => $membershipId, 'i' => $id, 'o' => $oldStatus, 'n' => $status]);
            }
            $db->commit();
            return $up->rowCount();
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function counts(): array
    {
        $db = config::getConnexion();
        $row = $db->query("SELECT SUM(status = 'pending') AS pending, SUM(type = 'pharmacy') AS pharmacies, SUM(type = 'supplier') AS suppliers
                           FROM organization WHERE type <> 'central'")->fetch();
        return ['pending' => (int) $row['pending'], 'pharmacies' => (int) $row['pharmacies'], 'suppliers' => (int) $row['suppliers']];
    }

    // ---------- CREATE / UPDATE / DELETE (back office) ----------
    public function addOrganization(Organization $o, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("INSERT INTO organization (name, type, licence_number, city, status) VALUES (:n, :t, :l, :c, :s)")
               ->execute(['n' => $o->getName(), 't' => $o->getType(), 'l' => $o->getLicenceNumber(), 'c' => $o->getCity(), 's' => $o->getStatus()]);
            $id = (int) $db->lastInsertId();
            $this->audit($db, $membershipId, 'create', $id, null, $o->getName());
            $db->commit();
            return $id;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function updateOrganization(Organization $o, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $old = $db->prepare("SELECT status, type FROM organization WHERE id = :id");
            $old->execute(['id' => $o->getId()]);
            $before = $old->fetch();
            if (!$before || $before['type'] === 'central') { $db->rollBack(); return false; }   // the central pharmacy is read-only
            $db->prepare("UPDATE organization SET name = :n, type = :t, licence_number = :l, city = :c, status = :s WHERE id = :id")
               ->execute(['n' => $o->getName(), 't' => $o->getType(), 'l' => $o->getLicenceNumber(), 'c' => $o->getCity(), 's' => $o->getStatus(), 'id' => $o->getId()]);
            $this->audit($db, $membershipId, 'update', $o->getId(), $before['status'], $o->getStatus());
            $db->commit();
            return true;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // returns the number of deleted rows, or a string explaining why it is refused
    public function deleteOrganization($id, $membershipId)
    {
        $db = config::getConnexion();
        try {
            $org = $this->getOrganizationById($id);
            if (!$org) { return 0; }
            if ($org['type'] === 'central') { return 'The central pharmacy cannot be deleted.'; }
            $c = $db->prepare("SELECT COUNT(*) FROM membership WHERE organization_id = :id");
            $c->execute(['id' => $id]);
            if ((int) $c->fetchColumn() > 0) { return 'This organization still has members. Remove them first, or suspend the organization.'; }
            $db->beginTransaction();
            $q = $db->prepare("DELETE FROM organization WHERE id = :id");
            $q->execute(['id' => $id]);
            $this->audit($db, $membershipId, 'delete', $id, $org['name'], null);
            $db->commit();
            return $q->rowCount();
        } catch (PDOException $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            if ($e->getCode() === '23000') { return 'This organization has history (stock, orders...) and cannot be deleted. Suspend it instead.'; }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // owner of an organization edits his own name / city (front office)
    public function updateOwnOrganization($id, $name, $city)
    {
        $db = config::getConnexion();
        try {
            $db->prepare("UPDATE organization SET name = :n, city = :c WHERE id = :id AND type <> 'central'")
               ->execute(['n' => $name, 'c' => $city, 'id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function licenceExists($licence, $excludeId = 0): bool
    {
        $db = config::getConnexion();
        $q = $db->prepare("SELECT COUNT(*) FROM organization WHERE licence_number = :l AND id <> :id");
        $q->execute(['l' => $licence, 'id' => $excludeId]);
        return (int) $q->fetchColumn() > 0;
    }

    // ---------- SERVER-SIDE VALIDATION ----------
    // $withAdminFields = type + status (admin form); the owner form only has name and city
    public function validate(array $d, int $excludeId = 0, bool $withAdminFields = true, bool $licenceRequired = true): array
    {
        $errors = [];
        $name = trim($d['org_name'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) { $errors[] = 'Organization name must have 2 to 120 characters.'; }
        if (mb_strlen(trim($d['city'] ?? '')) > 100) { $errors[] = 'City is too long (100 characters max).'; }
        if ($withAdminFields || $licenceRequired) {
            $lic = trim($d['licence_number'] ?? '');
            if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9\-\/ ]{2,79}$/', $lic)) { $errors[] = 'Licence number: 3 to 80 characters (letters, digits, - and /).'; }
            elseif ($this->licenceExists($lic, $excludeId)) { $errors[] = 'This licence number is already registered.'; }
            if (!in_array($d['org_type'] ?? '', ['pharmacy', 'supplier'], true)) { $errors[] = 'Invalid organization type.'; }
        }
        if ($withAdminFields && !in_array($d['status'] ?? '', ['pending', 'approved', 'suspended'], true)) { $errors[] = 'Invalid status.'; }
        return $errors;
    }

    private function audit($db, $membershipId, $action, $entityId, $old, $new)
    {
        $db->prepare("INSERT INTO audit_log (membership_id, action, entity_type, entity_id, old_value, new_value)
                      VALUES (:m, :a, 'organization', :i, :o, :n)")
           ->execute(['m' => $membershipId, 'a' => $action, 'i' => $entityId, 'o' => $old, 'n' => $new]);
    }
}
