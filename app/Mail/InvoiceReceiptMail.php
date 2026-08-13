<?php

namespace App\Mail;

use App\Models\Invoice;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class InvoiceReceiptMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Invoice $invoice,
        public ?Payment $payment = null
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subject = $this->payment
            ? "Payment Receipt & Invoice #{$this->invoice->invoice_number}"
            : "Invoice Statement #{$this->invoice->invoice_number}";

        return new Envelope(
            subject: $subject,
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'emails.invoice_receipt',
            with: [
                'invoice' => $this->invoice,
                'payment' => $this->payment,
                'client' => $this->invoice->client,
            ],
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        $this->invoice->load(['client', 'items.order', 'payments.createdByUser']);

        $pdfOutput = Pdf::loadView('invoices.pdf', [
            'invoice' => $this->invoice,
            'client' => $this->invoice->client,
            'items' => $this->invoice->items,
            'payments' => $this->invoice->payments,
            'balance' => max(0, $this->invoice->total_amount - $this->invoice->paid_amount),
        ])->output();

        return [
            Attachment::fromData(fn () => $pdfOutput, "Invoice_{$this->invoice->invoice_number}.pdf")
                ->withMime('application/pdf'),
        ];
    }
}
