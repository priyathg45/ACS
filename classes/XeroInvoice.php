<?php
class XeroInvoice {
    private $id;
    private $invoice_number;
    private $contact_name;
    private $contact_email;
    private $date;
    private $due_date;
    private $total;
    private $status;
    private $is_approved;
    private $invoice_created;
    private $json_payload;

    public function __construct($data = []) {
        $this->id = $data['id'] ?? null;
        $this->invoice_number = $data['invoice_number'] ?? 'N/A';
        $this->contact_name = $data['contact_name'] ?? null;
        $this->contact_email = $data['contact_email'] ?? 'unknown@example.com';
        $this->date = $data['date'] ?? null;
        $this->due_date = $data['due_date'] ?? null;
        $this->total = $data['total'] ?? 0.0;
        $this->status = $data['status'] ?? 'Pending';
        $this->is_approved = $data['is_approved'] ?? false;
        $this->invoice_created = $data['invoice_created'] ?? null;
        $this->json_payload = $data['json_payload'] ?? null;
    }

    // Getters
    public function getId() { return $this->id; }
    public function getInvoiceNumber() { return $this->invoice_number; }
    public function getContactName() { return $this->contact_name; }
    public function getContactEmail() { return $this->contact_email; }
    public function getDate() { return $this->date; }
    public function getDueDate() { return $this->due_date; }
    public function getTotal() { return $this->total; }
    public function getStatus() { return $this->status; }
    public function isApproved() { return $this->is_approved; }
    public function getInvoiceCreated() { return $this->invoice_created; }
    public function getJsonPayload() { return $this->json_payload; }

    // Setters
    public function setId($id) { $this->id = $id; }
    public function setInvoiceNumber($invoice_number) { $this->invoice_number = $invoice_number; }
    public function setContactName($contact_name) { $this->contact_name = $contact_name; }
    public function setContactEmail($contact_email) { $this->contact_email = $contact_email; }
    public function setDate($date) { $this->date = $date; }
    public function setDueDate($due_date) { $this->due_date = $due_date; }
    public function setTotal($total) { $this->total = $total; }
    public function setStatus($status) { $this->status = $status; }
    public function setIsApproved($is_approved) { $this->is_approved = $is_approved; }
    public function setInvoiceCreated($invoice_created) { $this->invoice_created = $invoice_created; }
    public function setJsonPayload($json_payload) { $this->json_payload = $json_payload; }

    // Method to convert to array for display or API use
    public function toArray() {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'contact_name' => $this->contact_name,
            'contact_email' => $this->contact_email,
            'date' => $this->date,
            'due_date' => $this->due_date,
            'total' => $this->total,
            'status' => $this->status,
            'is_approved' => $this->is_approved,
            'invoice_created' => $this->invoice_created,
            'json_payload' => $this->json_payload
        ];
    }
}
?>