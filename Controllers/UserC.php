<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../Models/User.php';
require_once __DIR__ . '/../Models/Membership.php';
require_once __DIR__ . '/../Models/Organization.php';

class UserC
{
    const ROLES = ['owner', 'manager', 'staff', 'admin'];

    // ---------- READ (JOIN user - membership - organization) ----------
    public function listUsers(string $q = '', string $role = '')
    {
        $sql = "SELECT u.id, u.full_name, u.email, u.phone, u.is_active, u.created_at,
                       m.role, m.status AS membership_status, o.name AS organization, o.type AS organization_type
                FROM `user` u
                LEFT JOIN membership m   ON m.user_id = u.id
                LEFT JOIN organization o ON o.id = m.organization_id
                WHERE 1 = 1";
        $params = [];
        if ($q !== '') {
            $sql .= " AND (u.full_name LIKE :q OR u.email LIKE :q OR o.name LIKE :q)";
            $params['q'] = '%' . $q . '%';
        }
        if ($role !== '') {
            $sql .= " AND m.role = :role";
            $params['role'] = $role;
        }
        $sql .= " ORDER BY u.id DESC";
        $db = config::getConnexion();
        try {
            $query = $db->prepare($sql);
            $query->execute($params);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getUserById($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM `user` WHERE id = :id");
            $query->execute(['id' => $id]);
            return $query->fetch();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getUserByEmail($email)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT * FROM `user` WHERE email = :email");
            $query->execute(['email' => $email]);
            return $query->fetch();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // memberships of one user (JOIN membership - organization)
    public function getMemberships($userId)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT m.id, m.role, m.status, o.name AS organization, o.type AS organization_type
                                   FROM membership m INNER JOIN organization o ON o.id = m.organization_id
                                   WHERE m.user_id = :id ORDER BY o.name");
            $query->execute(['id' => $userId]);
            return $query->fetchAll();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function getMembershipForUser($userId)
    {
        $list = $this->getMemberships($userId);
        return $list[0] ?? null;
    }

    public function emailExists($email, $excludeId = 0): bool
    {
        $db = config::getConnexion();
        $query = $db->prepare("SELECT COUNT(*) FROM `user` WHERE email = :email AND id <> :id");
        $query->execute(['email' => $email, 'id' => $excludeId]);
        return (int) $query->fetchColumn() > 0;
    }

    public function countUsers(): array
    {
        $db = config::getConnexion();
        $row = $db->query("SELECT COUNT(*) AS total, COALESCE(SUM(is_active = 1), 0) AS active FROM `user`")->fetch();
        return $row;
    }

    // ---------- CREATE (user + optional membership, in one transaction) ----------
    public function addUser(User $user, ?Membership $membership = null)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $query = $db->prepare("INSERT INTO `user` (full_name, email, password_hash, phone, is_active)
                                   VALUES (:full_name, :email, :password_hash, :phone, :is_active)");
            $query->execute([
                'full_name'     => $user->getFullName(),
                'email'         => $user->getEmail(),
                'password_hash' => $user->getPasswordHash(),
                'phone'         => $user->getPhone(),
                'is_active'     => $user->getIsActive(),
            ]);
            $id = (int) $db->lastInsertId();
            if ($membership !== null && $membership->getOrganizationId()) {
                $m = $db->prepare("INSERT INTO membership (user_id, organization_id, role, status)
                                   VALUES (:user_id, :organization_id, :role, :status)");
                $m->execute([
                    'user_id'         => $id,
                    'organization_id' => $membership->getOrganizationId(),
                    'role'            => $membership->getRole(),
                    'status'          => $membership->getStatus(),
                ]);
            }
            $db->commit();
            return $id;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- REGISTER : USER + ORGANIZATION (pending) + MEMBERSHIP (owner) in one transaction ----------
    public function registerOwner(User $user, Organization $org)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $db->prepare("INSERT INTO `user` (full_name, email, password_hash, phone, is_active) VALUES (:n, :e, :p, :ph, 1)")
               ->execute(['n' => $user->getFullName(), 'e' => $user->getEmail(), 'p' => $user->getPasswordHash(), 'ph' => $user->getPhone()]);
            $uid = (int) $db->lastInsertId();
            $db->prepare("INSERT INTO organization (name, type, licence_number, city, status) VALUES (:n, :t, :l, :c, 'pending')")
               ->execute(['n' => $org->getName(), 't' => $org->getType(), 'l' => $org->getLicenceNumber(), 'c' => $org->getCity()]);
            $oid = (int) $db->lastInsertId();
            $db->prepare("INSERT INTO membership (user_id, organization_id, role, status) VALUES (:u, :o, 'owner', 'active')")
               ->execute(['u' => $uid, 'o' => $oid]);
            $db->commit();
            return $uid;
        } catch (Exception $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- UPDATE ----------
    public function updateUser(User $user, ?Membership $membership = null)
    {
        $db = config::getConnexion();
        try {
            $db->beginTransaction();
            $sql = "UPDATE `user` SET full_name = :full_name, email = :email, phone = :phone, is_active = :is_active";
            $params = [
                'full_name' => $user->getFullName(),
                'email'     => $user->getEmail(),
                'phone'     => $user->getPhone(),
                'is_active' => $user->getIsActive(),
                'id'        => $user->getId(),
            ];
            if ($user->getPasswordHash()) {            // password changed only when provided
                $sql .= ", password_hash = :password_hash";
                $params['password_hash'] = $user->getPasswordHash();
            }
            $sql .= " WHERE id = :id";
            $db->prepare($sql)->execute($params);

            if ($membership !== null) {
                $cur = $db->prepare("SELECT id FROM membership WHERE user_id = :id ORDER BY id LIMIT 1");
                $cur->execute(['id' => $user->getId()]);
                $mid = $cur->fetchColumn();
                $p = ['o' => $membership->getOrganizationId(), 'r' => $membership->getRole(), 's' => $membership->getStatus()];
                if ($membership->getOrganizationId() && $mid) {
                    $db->prepare("UPDATE membership SET organization_id = :o, role = :r, status = :s WHERE id = :mid")->execute($p + ['mid' => $mid]);
                } elseif ($membership->getOrganizationId()) {
                    $db->prepare("INSERT INTO membership (user_id, organization_id, role, status) VALUES (:u, :o, :r, :s)")->execute($p + ['u' => $user->getId()]);
                } elseif ($mid) {
                    $db->prepare("DELETE FROM membership WHERE id = :mid")->execute(['mid' => $mid]);
                }
            }
            $db->commit();
            return true;
        } catch (PDOException $e) {
            if ($db->inTransaction()) { $db->rollBack(); }
            if ($e->getCode() === '23000') { return false; }   // duplicate membership or membership used elsewhere
            die('Erreur : ' . $e->getMessage());
        }
    }

    // profile edit by the user himself (no role / status change)
    public function updateProfile($id, $fullName, $phone, ?string $newHash = null)
    {
        $db = config::getConnexion();
        try {
            $sql = "UPDATE `user` SET full_name = :full_name, phone = :phone";
            $params = ['full_name' => $fullName, 'phone' => $phone, 'id' => $id];
            if ($newHash) { $sql .= ", password_hash = :h"; $params['h'] = $newHash; }
            $db->prepare($sql . " WHERE id = :id")->execute($params);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    public function toggleActive($id)
    {
        $db = config::getConnexion();
        try {
            $db->prepare("UPDATE `user` SET is_active = 1 - is_active WHERE id = :id")->execute(['id' => $id]);
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- DELETE (memberships are removed by ON DELETE CASCADE) ----------
    public function deleteUser($id)
    {
        $db = config::getConnexion();
        try {
            $query = $db->prepare("DELETE FROM `user` WHERE id = :id");
            $query->execute(['id' => $id]);
            return $query->rowCount();
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { return false; }   // user has history (audit_log, orders...) : deactivate instead
            die('Erreur : ' . $e->getMessage());
        }
    }

    // ---------- LOGIN ----------
    // returns the session array, or null when credentials are wrong, or ['error' => ...]
    public function login($email, $password)
    {
        $row = $this->getUserByEmail($email);
        if (!$row || !password_verify($password, $row['password_hash'])) { return null; }
        if ((int) $row['is_active'] !== 1) { return ['error' => 'This account is deactivated. Contact the administrator.']; }
        $db = config::getConnexion();
        try {
            $query = $db->prepare("SELECT m.id AS membership_id, m.role, o.id AS org_id, o.name AS org_name, o.type AS org_type
                                   FROM membership m INNER JOIN organization o ON o.id = m.organization_id
                                   WHERE m.user_id = :u AND m.status = 'active'
                                   ORDER BY (m.role = 'admin') DESC, m.id LIMIT 1");
            $query->execute(['u' => $row['id']]);
            $m = $query->fetch();
        } catch (Exception $e) {
            die('Erreur : ' . $e->getMessage());
        }
        if (!$m) { return ['error' => 'Your account is not linked to any active organization.']; }
        return ['id' => (int) $row['id'], 'full_name' => $row['full_name'], 'email' => $row['email'],
                'membership_id' => (int) $m['membership_id'], 'role' => $m['role'],
                'org_id' => (int) $m['org_id'], 'org_name' => $m['org_name'], 'org_type' => $m['org_type']];
    }

    // ---------- SERVER-SIDE VALIDATION (returns a list of error messages) ----------
    public function validate(array $d, bool $passwordRequired, int $excludeId = 0): array
    {
        $errors = [];
        $name = trim($d['full_name'] ?? '');
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) { $errors[] = 'Full name must have 3 to 100 characters.'; }
        $email = trim($d['email'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Email address is not valid.'; }
        elseif ($this->emailExists($email, $excludeId)) { $errors[] = 'This email is already used.'; }
        $phone = trim($d['phone'] ?? '');
        if ($phone !== '' && !preg_match('/^\+?[0-9 ]{8,15}$/', $phone)) { $errors[] = 'Phone must contain 8 to 15 digits.'; }
        $pwd = $d['password'] ?? '';
        if ($passwordRequired || $pwd !== '') {
            if (strlen($pwd) < 8 || !preg_match('/[A-Za-z]/', $pwd) || !preg_match('/[0-9]/', $pwd)) {
                $errors[] = 'Password needs at least 8 characters with letters and digits.';
            }
        }
        if (!empty($d['role']) && !in_array($d['role'], self::ROLES, true)) { $errors[] = 'Unknown role.'; }
        return $errors;
    }
}
