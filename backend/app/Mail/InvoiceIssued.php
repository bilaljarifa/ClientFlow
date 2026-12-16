<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class InvoiceIssued extends Mailable
{
    use Queueable;

    public function __construct(
        public string $invoiceNumber,
        public string $amount,
        public string $currency,
        public ?string $dueDate,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: "Invoice {$this->invoiceNumber} has been issued");
    }

    public function content(): Content
    {
        return new Content(text: 'mail.invoice-issued');
    }
}
