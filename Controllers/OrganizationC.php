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
    public function listAll(string $status = '')
    {
        $sql = "SELECT o.*, COUNT(m.id) AS members
                FROM organization o LEFT JOIN membership m ON m.organization_id = o.id
                WHERE o.type <> 'central'";
        $params = [];
        if ($status !== '') { $sql .= " AND o.status = :s"; $params['s'] = $status; }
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
}
