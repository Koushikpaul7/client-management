<?php

use App\Models\AdminActivityLog;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MailLog;
use App\Models\Order;
use App\Models\OrderCustomValue;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;

uses(RefreshDatabase::class);

test('user model supports active scope, soft deletes, and relationships', function () {
    $activeUser = User::create([
        'name' => 'Admin User',
        'email' => 'admin@emmclients.com',
        'password' => 'secret123',
        'role' => 'super_admin',
        'status' => 'active',
        'last_login_at' => now(),
        'last_login_ip' => '127.0.0.1',
    ]);

    $disabledUser = User::create([
        'name' => 'Disabled User',
        'email' => 'disabled@emmclients.com',
        'password' => 'secret123',
        'role' => 'staff_admin',
        'status' => 'disabled',
    ]);

    expect(User::active()->count())->toBe(1)
        ->and(User::active()->first()->id)->toBe($activeUser->id);

    $log = AdminActivityLog::create([
        'user_id' => $activeUser->id,
        'action' => 'user_login',
        'ip_address' => '127.0.0.1',
        'details' => ['browser' => 'Chrome'],
    ]);

    expect($activeUser->adminActivityLogs->first()->id)->toBe($log->id)
        ->and($log->user->id)->toBe($activeUser->id);

    $activeUser->delete();
    expect(User::count())->toBe(1)
        ->and(User::withTrashed()->count())->toBe(2);
});

test('client model supports active scope, soft deletes, and relationships', function () {
    $activeClient = Client::create([
        'name' => 'Acme Corp',
        'company_name' => 'Acme Inc.',
        'email' => 'contact@acme.com',
        'phone' => '+123456789',
        'billing_address' => '123 Tech Street',
        'status' => 'active',
    ]);

    $inactiveClient = Client::create([
        'name' => 'Old Client',
        'email' => 'old@client.com',
        'status' => 'inactive',
    ]);

    expect(Client::active()->count())->toBe(1)
        ->and(Client::active()->first()->id)->toBe($activeClient->id);

    $mailLog = MailLog::create([
        'client_id' => $activeClient->id,
        'recipient_email' => $activeClient->email,
        'email_subject' => 'Service Expiry Notice',
        'mail_type' => 'expiry_30d',
        'status' => 'sent',
        'dispatched_at' => now(),
    ]);

    expect($activeClient->mailLogs->first()->id)->toBe($mailLog->id)
        ->and($mailLog->client->id)->toBe($activeClient->id);

    $activeClient->delete();
    expect(Client::count())->toBe(1)
        ->and(Client::withTrashed()->count())->toBe(2);
});

test('order model supports active scope, expiringInDays scope, soft deletes, and custom values', function () {
    $client = Client::create([
        'name' => 'John Doe',
        'email' => 'john@example.com',
        'status' => 'active',
    ]);

    $orderExpiringSoon = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Premium VPS Hosting',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today()->subYear(),
        'expiry_date' => Carbon::today()->addDays(10),
        'billing_cycle' => 'yearly',
        'amount' => 299.99,
        'status' => 'active',
    ]);

    $orderFarExpiry = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Domain Registration',
        'service_type' => 'domain',
        'purchase_date' => Carbon::today(),
        'expiry_date' => Carbon::today()->addDays(90),
        'billing_cycle' => 'yearly',
        'amount' => 15.00,
        'status' => 'active',
    ]);

    $cancelledOrder = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Custom App Dev',
        'service_type' => 'web_dev',
        'purchase_date' => Carbon::today(),
        'expiry_date' => null,
        'billing_cycle' => 'one_time',
        'amount' => 1500.00,
        'status' => 'cancelled',
    ]);

    expect(Order::active()->count())->toBe(2)
        ->and(Order::expiringInDays(15)->count())->toBe(1)
        ->and(Order::expiringInDays(15)->first()->id)->toBe($orderExpiringSoon->id)
        ->and(Order::expiringInDays(100)->count())->toBe(2);

    $customField = CustomField::create([
        'field_label' => 'cPanel Password',
        'field_type' => 'encrypted_password',
        'is_required' => true,
    ]);

    $customValue = OrderCustomValue::create([
        'order_id' => $orderExpiringSoon->id,
        'custom_field_id' => $customField->id,
        'value' => 'SuperSecretPass123!',
    ]);

    expect($orderExpiringSoon->customValues->first()->value)->toBe('SuperSecretPass123!')
        ->and($customValue->customField->field_label)->toBe('cPanel Password')
        ->and($customField->orderCustomValues->first()->id)->toBe($customValue->id);

    $orderExpiringSoon->delete();
    expect(Order::count())->toBe(2)
        ->and(Order::withTrashed()->count())->toBe(3);
});

test('invoice model supports overdue scope, items, payments, and relationships', function () {
    $staff = User::create([
        'name' => 'Staff Member',
        'email' => 'staff@emmclients.com',
        'password' => 'password',
        'role' => 'staff_admin',
        'status' => 'active',
    ]);

    $client = Client::create([
        'name' => 'Tech Corp',
        'email' => 'billing@techcorp.com',
        'status' => 'active',
    ]);

    $overdueInvoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-0001',
        'total_amount' => 500.00,
        'paid_amount' => 100.00,
        'status' => 'partially_paid',
        'due_date' => Carbon::today()->subDays(5),
    ]);

    $paidInvoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-0002',
        'total_amount' => 200.00,
        'paid_amount' => 200.00,
        'status' => 'paid',
        'due_date' => Carbon::today()->subDays(10),
    ]);

    expect(Invoice::overdue()->count())->toBe(1)
        ->and(Invoice::overdue()->first()->id)->toBe($overdueInvoice->id);

    $item = InvoiceItem::create([
        'invoice_id' => $overdueInvoice->id,
        'description' => 'Web Development Milestone 1',
        'amount' => 500.00,
    ]);

    $payment = Payment::create([
        'invoice_id' => $overdueInvoice->id,
        'amount_paid' => 100.00,
        'payment_method' => 'bank_transfer',
        'transaction_reference' => 'TXN-998877',
        'payment_date' => now(),
        'created_by_user_id' => $staff->id,
    ]);

    expect($overdueInvoice->items->first()->id)->toBe($item->id)
        ->and($overdueInvoice->payments->first()->id)->toBe($payment->id)
        ->and($payment->createdByUser->id)->toBe($staff->id)
        ->and($staff->payments->first()->id)->toBe($payment->id);

    $overdueInvoice->delete();
    expect(Invoice::count())->toBe(1)
        ->and(Invoice::withTrashed()->count())->toBe(2);
});
