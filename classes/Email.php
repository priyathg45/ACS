<?php

class Email
{
    private $toEmail;
    private $subject;
    private $body;

    public function __construct() {
    }

    public function getToEmail() {
        return $this->toEmail;
    }

    public function setToEmail($toEmail) {
        $this->toEmail = $toEmail;
    }

    public function getSubject() {
        return $this->subject;
    }

    public function setSubject($subject) {
        $this->subject = $subject;
    }

    public function getBody() {
        return $this->body;
    }

    public function setBody($body) {
        $this->body = $body;
    }
}