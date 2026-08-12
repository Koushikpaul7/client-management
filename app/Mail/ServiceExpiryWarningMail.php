<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ServiceExpiryWarningMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public Order $order,
        public string $stage
    ) {}

    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        $subjectMap = [
            'expiry_30d' => "Notice: Service '{$this->order->service_name}' Expires in 30 Days",
            'expiry_15d' => "Warning: Service '{$this->order->service_name}' Expires in 15 Days",
            'expiry_3d' => "URGENT: Service '{$this->order->service_name}' Expires in 3 Days!",
        ];

        $subject = $subjectMap[$this->stage] ?? "Service Expiry Notice: {$this->order->service_name}";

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
            view: 'emails.service_expiry',
            with: [
                'order' => $this->order,
                'stage' => $this->stage,
            ],
        );
    }
}
