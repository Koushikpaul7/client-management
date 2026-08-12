<?php

use App\Mail\OverdueInvoiceReminderMail;
use App\Mail\ServiceExpiryWarningMail;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\OrderCustomValue;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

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

test('command center renders executive KPI panel and metrics', function () {
    $client = Client::create([
        'name' => 'Acme Corp',
        'email' => 'acme@corp.com',
        'status' => 'active',
    ]);

    // Active Monthly Order ($100/mo)
    Order::create([
        'client_id' => $client->id,
        'service_name' => 'VPS Server 1',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today()->subMonth(),
        'expiry_date' => Carbon::today()->addDays(10),
        'billing_cycle' => 'monthly',
        'amount' => 100.00,
        'status' => 'active',
    ]);

    // Unpaid Invoice ($250)
    Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-0001',
        'total_amount' => 250.00,
        'paid_amount' => 50.00,
        'status' => 'partially_paid',
        'due_date' => Carbon::today()->subDays(2),
    ]);

    $response = $this->get('/dashboard');

    $response->assertStatus(200);
    $response->assertSee('Outstanding Dues');
    $response->assertSee('BDT 200.00'); // Unpaid dues (250 - 50)
    $response->assertSee('Acme Corp');
});

test('command center supports live search filtering across name email domain and IP', function () {
    $client1 = Client::create([
        'name' => 'Alpha Client',
        'email' => 'alpha@test.com',
        'company_name' => 'Alpha Inc',
        'status' => 'active',
    ]);

    $client2 = Client::create([
        'name' => 'Beta Client',
        'email' => 'beta@test.com',
        'company_name' => 'Beta Corp',
        'status' => 'active',
    ]);

    $customField = CustomField::create([
        'field_label' => 'Server IP',
        'field_type' => 'text',
    ]);

    $order2 = Order::create([
        'client_id' => $client2->id,
        'service_name' => 'Dedicated IP Server',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today(),
        'billing_cycle' => 'monthly',
        'amount' => 120.00,
        'status' => 'active',
    ]);

    OrderCustomValue::create([
        'order_id' => $order2->id,
        'custom_field_id' => $customField->id,
        'value' => '192.168.10.99',
    ]);

    // Search by IP address
    $responseIp = $this->get('/dashboard?search=192.168.10.99');
    $responseIp->assertStatus(200);
    $responseIp->assertSee('Beta Client');
    $responseIp->assertDontSee('Alpha Client');
});

test('executes bulk actions for payment reminders expiry warnings and service suspensions', function () {
    Mail::fake();

    $client1 = Client::create([
        'name' => 'Client One',
        'email' => 'client1@test.com',
        'status' => 'active',
    ]);

    $client2 = Client::create([
        'name' => 'Client Two',
        'email' => 'client2@test.com',
        'status' => 'active',
    ]);

    $invoice1 = Invoice::create([
        'client_id' => $client1->id,
        'invoice_number' => 'INV-BULK-001',
        'total_amount' => 300.00,
        'paid_amount' => 0.00,
        'status' => 'overdue',
        'due_date' => Carbon::today()->subDays(5),
    ]);

    $order2 = Order::create([
        'client_id' => $client2->id,
        'service_name' => 'VPS 2',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today()->subMonth(),
        'expiry_date' => Carbon::today()->addDays(10),
        'billing_cycle' => 'monthly',
        'amount' => 80.00,
        'status' => 'active',
    ]);

    // 1. Bulk Send Payment Reminders
    $resReminders = $this->post(route('bulk-actions.execute'), [
        'client_ids' => [$client1->id],
        'action' => 'bulk_send_payment_reminders',
    ]);
    $resReminders->assertRedirect();
    Mail::assertQueued(OverdueInvoiceReminderMail::class);

    // 2. Bulk Send Expiry Warnings
    $resExpiry = $this->post(route('bulk-actions.execute'), [
        'client_ids' => [$client2->id],
        'action' => 'bulk_send_expiry_warnings',
    ]);
    $resExpiry->assertRedirect();
    Mail::assertQueued(ServiceExpiryWarningMail::class);

    // 3. Bulk Suspend Services
    $resSuspend = $this->post(route('bulk-actions.execute'), [
        'client_ids' => [$client2->id],
        'action' => 'bulk_suspend_services',
    ]);
    $resSuspend->assertRedirect();
    expect($order2->fresh()->status)->toBe('suspended');
});
