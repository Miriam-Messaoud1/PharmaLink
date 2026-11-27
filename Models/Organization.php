<?php
// Entity class ORGANIZATION (central | supplier | pharmacy)
class Organization
{
    private ?int $id;
    private ?string $name;
    private ?string $type;            // central | supplier | pharmacy
    private ?string $licence_number;
    private ?string $city;
    private ?string $status;          // pending | approved | suspended
    private ?string $created_at;

    public function __construct($id = null, $name = null, $type = 'pharmacy', $licence_number = null, $city = null, $status = 'pending', $created_at = null)
    {
        $this->id = $id; $this->name = $name; $this->type = $type; $this->licence_number = $licence_number;
        $this->city = $city; $this->status = $status; $this->created_at = $created_at;
    }
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getType() { return $this->type; }
    public function getLicenceNumber() { return $this->licence_number; }
    public function getCity() { return $this->city; }
    public function getStatus() { return $this->status; }
    public function getCreatedAt() { return $this->created_at; }
    public function setId($v) { $this->id = $v; }
    public function setName($v) { $this->name = $v; }
    public function setType($v) { $this->type = $v; }
    public function setLicenceNumber($v) { $this->licence_number = $v; }
    public function setCity($v) { $this->city = $v; }
    public function setStatus($v) { $this->status = $v; }
    public function setCreatedAt($v) { $this->created_at = $v; }
}
