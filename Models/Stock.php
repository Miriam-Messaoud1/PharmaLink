<?php
// Entity class STOCK : quantity of ONE batch held by ONE organization in ONE warehouse
class Stock
{
    private ?int $id;
    private ?int $organization_id;
    private ?int $warehouse_id;     // null = kept in the shop, no warehouse
    private ?int $batch_id;
    private ?int $quantity;

    public function __construct($id = null, $organization_id = null, $warehouse_id = null, $batch_id = null, $quantity = 0)
    {
        $this->id = $id; $this->organization_id = $organization_id; $this->warehouse_id = $warehouse_id;
        $this->batch_id = $batch_id; $this->quantity = $quantity;
    }
    public function getId() { return $this->id; }
    public function getOrganizationId() { return $this->organization_id; }
    public function getWarehouseId() { return $this->warehouse_id; }
    public function getBatchId() { return $this->batch_id; }
    public function getQuantity() { return $this->quantity; }
    public function setId($v) { $this->id = $v; }
    public function setOrganizationId($v) { $this->organization_id = $v; }
    public function setWarehouseId($v) { $this->warehouse_id = $v; }
    public function setBatchId($v) { $this->batch_id = $v; }
    public function setQuantity($v) { $this->quantity = $v; }
}
