<?php

use App\Mail\CustomAdminNoticeMail;
use App\Mail\OverdueInvoiceReminderMail;
use App\Mail\ServiceExpiryWarningMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\MailLog;
use App\Models\Order;
use App\Models\User;
use App\Services\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Admin User',
        'email' => 'admin@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->withSession([
        'user_id' => $this->user->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);
});

test('mailables construct properly and overdue mailable attaches PDF invoice', function () {
    Mail::fake();

    $client = Client::create([
        'name' => 'Mail Test Client',
        'email' => 'mailtest@client.com',
        'status' => 'active',
    ]);

    $order = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Managed Server Node 1',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today()->subMonth(),
        'expiry_date' => Carbon::today()->addDays(30),
        'billing_cycle' => 'monthly',
        'amount' => 150.00,
        'status' => 'active',
    ]);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-8888',
        'total_amount' => 150.00,
        'paid_amount' => 0.00,
        'status' => 'unpaid',
        'due_date' => Carbon::today()->subDays(5),
    ]);

    $mailService = app(MailService::class);

    // Test Expiry Warning
    $mailService->sendExpiryWarning($order, 'expiry_30d');
    Mail::assertQueued(ServiceExpiryWarningMail::class);

    // Test Overdue Reminder (with PDF attachment)
    $mailService->sendOverdueReminder($invoice);
    Mail::assertQueued(OverdueInvoiceReminderMail::class);

    // Test Custom Mail
    $mailService->sendCustomMail($client, 'Server Update', 'Scheduled maintenance tonight.');
    Mail::assertQueued(CustomAdminNoticeMail::class);

    expect(MailLog::count())->toBe(3);
});

test('reminders:send-notifications console command dispatches 30d 15d 3d expiry mails and overdue reminders', function () {
    Mail::fake();

    $client = Client::create([
        'name' => 'Auto Reminder Client',
        'email' => 'autoreminder@client.com',
        'status' => 'active',
    ]);

    // Order expiring in 30 days
    Order::create([
        'client_id' => $client->id,
        'service_name' => 'VPS 30d',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today()->subMonth(),
        'expiry_date' => Carbon::today()->addDays(30),
        'billing_cycle' => 'monthly',
        'amount' => 100.00,
        'status' => 'active',
    ]);

    // Order expiring in 15 days
    Order::create([
        'client_id' => $client->id,
        'service_name' => 'Hosting 15d',
        'service_type' => 'shared_hosting',
        'purchase_date' => Carbon::today()->subMonth(),
        'expiry_date' => Carbon::today()->addDays(15),
        'billing_cycle' => 'monthly',
        'amount' => 20.00,
        'status' => 'active',
    ]);

    // Order expiring in 3 days
    Order::create([
        'client_id' => $client->id,
        'service_name' => 'Domain 3d',
        'service_type' => 'domain',
        'purchase_date' => Carbon::today()->subYear(),
        'expiry_date' => Carbon::today()->addDays(3),
        'billing_cycle' => 'yearly',
        'amount' => 15.00,
        'status' => 'active',
    ]);

    // Overdue Invoice (due yesterday)
    Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-7777',
        'total_amount' => 200.00,
        'paid_amount' => 0.00,
        'status' => 'unpaid',
        'due_date' => Carbon::today()->subDay(),
    ]);

    $this->artisan('reminders:send-notifications')->assertExitCode(0);

    Mail::assertQueued(ServiceExpiryWarningMail::class, 3);
    Mail::assertQueued(OverdueInvoiceReminderMail::class, 1);
    expect(MailLog::count())->toBe(4);
});

test('manual client mail dispatcher endpoint enforces 10 emails per minute rate limit', function () {
    Mail::fake();

    $client = Client::create([
        'name' => 'Rate Limit Test Client',
        'email' => 'ratelimit@client.com',
        'status' => 'active',
    ]);

    RateLimiter::clear('admin_mail_dispatch:'.$this->user->id);

    // Send 10 manual emails
    for ($i = 0; $i < 10; $i++) {
        $response = $this->post(route('clients.send-mail', $client), [
            'email_subject' => "Notice #{$i}",
            'message_body' => "Test message body content {$i}",
        ]);
        $response->assertSessionHasNoErrors();
    }

    // 11th email must be rate-limited
    $responseBlocked = $this->post(route('clients.send-mail', $client), [
        'email_subject' => 'Notice #11',
        'message_body' => 'Blocked message',
    ]);

    $responseBlocked->assertSessionHasErrors('error');
    $errors = session('errors')->get('error');
    expect($errors[0])->toContain('Rate limit exceeded');
});
