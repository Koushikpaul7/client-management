<?php

namespace App\Services;

use App\Mail\CustomAdminNoticeMail;
use App\Mail\OverdueInvoiceReminderMail;
use App\Mail\ServiceExpiryWarningMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\MailLog;
use App\Models\Order;
use Illuminate\Support\Facades\Mail;
use Throwable;

class MailService
{
    /**
     * Dispatch service expiration warning email (30d, 15d, 3d) and record in mail_logs.
     */
    public function sendExpiryWarning(Order $order, string $stage): MailLog
    {
        $client = $order->client;
        $recipientEmail = $client?->email;
        $subjectMap = [
            'expiry_30d' => "Notice: Service '{$order->service_name}' Expires in 30 Days",
            'expiry_15d' => "Warning: Service '{$order->service_name}' Expires in 15 Days",
            'expiry_3d' => "URGENT: Service '{$order->service_name}' Expires in 3 Days!",
        ];
        $subject = $subjectMap[$stage] ?? "Service Expiry Notice: {$order->service_name}";

        $status = 'sent';
        $errorMessage = null;

        try {
            Mail::to($recipientEmail)->send(new ServiceExpiryWarningMail($order, $stage));
        } catch (Throwable $e) {
            $status = 'failed';
            $errorMessage = $e->getMessage();
        }

        return MailLog::create([
            'client_id' => $client?->id,
            'recipient_email' => $recipientEmail ?? 'unknown@client.com',
            'email_subject' => $subject,
            'mail_type' => $stage,
            'status' => $status,
            'error_message' => $errorMessage,
            'dispatched_at' => now(),
        ]);
    }

    /**
     * Dispatch overdue invoice reminder email with attached PDF and record in mail_logs.
     */
    public function sendOverdueReminder(Invoice $invoice): MailLog
    {
        $client = $invoice->client;
        $recipientEmail = $client?->email;
        $subject = "OVERDUE NOTICE: Payment Required for Invoice #{$invoice->invoice_number}";

        $status = 'sent';
        $errorMessage = null;

        try {
            Mail::to($recipientEmail)->send(new OverdueInvoiceReminderMail($invoice));
        } catch (Throwable $e) {
            $status = 'failed';
            $errorMessage = $e->getMessage();
        }

        return MailLog::create([
            'client_id' => $client?->id,
            'recipient_email' => $recipientEmail ?? 'unknown@client.com',
            'email_subject' => $subject,
            'mail_type' => 'overdue_bill',
            'status' => $status,
            'error_message' => $errorMessage,
            'dispatched_at' => now(),
        ]);
    }

    /**
     * Dispatch custom manual email to a client and record in mail_logs.
     */
    public function sendCustomMail(Client $client, string $subject, string $messageBody, string $mailType = 'custom_manual'): MailLog
    {
        $status = 'sent';
        $errorMessage = null;

        try {
            Mail::to($client->email)->send(new CustomAdminNoticeMail($client, $subject, $messageBody));
        } catch (Throwable $e) {
            $status = 'failed';
            $errorMessage = $e->getMessage();
        }

        return MailLog::create([
            'client_id' => $client->id,
            'recipient_email' => $client->email,
            'email_subject' => $subject,
            'mail_type' => $mailType,
            'status' => $status,
            'error_message' => $errorMessage,
            'dispatched_at' => now(),
        ]);
    }
}
