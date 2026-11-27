<?php
// Entity class USER (one table = one class, private attributes + getters/setters)
class User
{
    private ?int $id;
    private ?string $full_name;
    private ?string $email;
    private ?string $password_hash;
    private ?string $phone;
    private ?int $is_active;
    private ?string $created_at;

    public function __construct($id = null, $full_name = null, $email = null, $password_hash = null, $phone = null, $is_active = 1, $created_at = null)
    {
        $this->id            = $id;
        $this->full_name     = $full_name;
        $this->email         = $email;
        $this->password_hash = $password_hash;
        $this->phone         = $phone;
        $this->is_active     = $is_active;
        $this->created_at    = $created_at;
    }

    public function getId() { return $this->id; }
    public function getFullName() { return $this->full_name; }
    public function getEmail() { return $this->email; }
    public function getPasswordHash() { return $this->password_hash; }
    public function getPhone() { return $this->phone; }
    public function getIsActive() { return $this->is_active; }
    public function getCreatedAt() { return $this->created_at; }

    public function setId($id) { $this->id = $id; }
    public function setFullName($v) { $this->full_name = $v; }
    public function setEmail($v) { $this->email = $v; }
    public function setPasswordHash($v) { $this->password_hash = $v; }
    public function setPhone($v) { $this->phone = $v; }
    public function setIsActive($v) { $this->is_active = $v; }
    public function setCreatedAt($v) { $this->created_at = $v; }
}
