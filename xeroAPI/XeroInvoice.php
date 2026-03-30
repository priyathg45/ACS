<?php
class XeroInvoice {
    private $data;

    public function __construct(array $data) {
        $this->data = $data;
    }

    public function toArray() {
        // Return all data, ensuring invoice_created and contact_email are included
        return $this->data;
    }
}
?>