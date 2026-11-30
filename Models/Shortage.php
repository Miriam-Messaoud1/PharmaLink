<?php
// Entity class SHORTAGE_REPORT : an organization reports that it is running short of a product
class Shortage
{
    private ?int $id;
    private ?int $product_id;
    private ?int $organization_id;
    private ?int $reported_by;        // membership id of the person who filed the report
    private ?int $quantity_needed;    // optional
    private ?string $note;
    private ?string $status;          // open | resolved

    public function __construct($id = null, $product_id = null, $organization_id = null, $reported_by = null, $quantity_needed = null, $note = null, $status = 'open')
    {
        $this->id = $id; $this->product_id = $product_id; $this->organization_id = $organization_id;
        $this->reported_by = $reported_by; $this->quantity_needed = $quantity_needed; $this->note = $note; $this->status = $status;
    }
    public function getId() { return $this->id; }
    public function getProductId() { return $this->product_id; }
    public function getOrganizationId() { return $this->organization_id; }
    public function getReportedBy() { return $this->reported_by; }
    public function getQuantityNeeded() { return $this->quantity_needed; }
    public function getNote() { return $this->note; }
    public function getStatus() { return $this->status; }
    public function setId($v) { $this->id = $v; }
    public function setProductId($v) { $this->product_id = $v; }
    public function setOrganizationId($v) { $this->organization_id = $v; }
    public function setReportedBy($v) { $this->reported_by = $v; }
    public function setQuantityNeeded($v) { $this->quantity_needed = $v; }
    public function setNote($v) { $this->note = $v; }
    public function setStatus($v) { $this->status = $v; }
}
