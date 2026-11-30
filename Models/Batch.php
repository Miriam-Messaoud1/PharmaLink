<?php
// Entity class BATCH : one production run (lot) of a product, with its own expiry date
class Batch
{
    private ?int $id;
    private ?int $product_id;
    private ?string $batch_number;
    private ?string $manufacture_date;
    private ?string $expiry_date;

    public function __construct($id = null, $product_id = null, $batch_number = null, $manufacture_date = null, $expiry_date = null)
    {
        $this->id = $id; $this->product_id = $product_id; $this->batch_number = $batch_number;
        $this->manufacture_date = $manufacture_date; $this->expiry_date = $expiry_date;
    }
    public function getId() { return $this->id; }
    public function getProductId() { return $this->product_id; }
    public function getBatchNumber() { return $this->batch_number; }
    public function getManufactureDate() { return $this->manufacture_date; }
    public function getExpiryDate() { return $this->expiry_date; }
    public function setId($v) { $this->id = $v; }
    public function setProductId($v) { $this->product_id = $v; }
    public function setBatchNumber($v) { $this->batch_number = $v; }
    public function setManufactureDate($v) { $this->manufacture_date = $v; }
    public function setExpiryDate($v) { $this->expiry_date = $v; }
}
