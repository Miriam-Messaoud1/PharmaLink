<?php
// Entity class MEMBERSHIP : links a USER to an ORGANIZATION with a role
class Membership
{
    private ?int $id;
    private ?int $user_id;
    private ?int $organization_id;
    private ?string $role;     // owner | manager | staff | admin
    private ?string $status;   // pending | active | suspended

    public function __construct($id = null, $user_id = null, $organization_id = null, $role = 'staff', $status = 'pending')
    {
        $this->id              = $id;
        $this->user_id         = $user_id;
        $this->organization_id = $organization_id;
        $this->role            = $role;
        $this->status          = $status;
    }

    public function getId() { return $this->id; }
    public function getUserId() { return $this->user_id; }
    public function getOrganizationId() { return $this->organization_id; }
    public function getRole() { return $this->role; }
    public function getStatus() { return $this->status; }

    public function setId($v) { $this->id = $v; }
    public function setUserId($v) { $this->user_id = $v; }
    public function setOrganizationId($v) { $this->organization_id = $v; }
    public function setRole($v) { $this->role = $v; }
    public function setStatus($v) { $this->status = $v; }
}
