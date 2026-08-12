<?php

use App\Models\AdminActivityLog;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->superAdmin = User::create([
        'name' => 'Super Admin',
        'email' => 'super@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->withSession([
        'user_id' => $this->superAdmin->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);
});

test('voiding a payment recalculates invoice balance and status inside a transaction', function () {
    $client = Client::create([
        'name' => 'Test Client',
        'email' => 'client@test.com',
        'status' => 'active',
    ]);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-VOID-001',
        'total_amount' => 500.00,
        'paid_amount' => 500.00,
        'status' => 'paid',
        'due_date' => Carbon::today()->addDays(5),
    ]);

    $payment = Payment::create([
        'invoice_id' => $invoice->id,
        'amount_paid' => 500.00,
        'payment_method' => 'bank_transfer',
        'payment_date' => Carbon::now(),
        'created_by_user_id' => $this->superAdmin->id,
    ]);

    $response = $this->delete(route('payments.destroy', $payment));

    $response->assertRedirect(route('invoices.show', $invoice));
    expect($invoice->fresh()->paid_amount)->toEqual(0.00);
    expect($invoice->fresh()->status)->toBe('unpaid');
    expect(Payment::find($payment->id))->toBeNull();
});

test('voiding a payment on paid invoice rolls back linked order expiry date and recalculates order status', function () {
    $client = Client::create([
        'name' => 'Acme Corp',
        'email' => 'acme@test.com',
        'status' => 'active',
    ]);

    $initialExpiry = Carbon::today()->addDays(10);

    $order = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Yearly Hosting',
        'service_type' => 'shared_hosting',
        'purchase_date' => Carbon::today()->subYear(),
        'expiry_date' => $initialExpiry,
        'billing_cycle' => 'yearly',
        'amount' => 120.00,
        'status' => 'expiring_soon',
    ]);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-RENEW-001',
        'total_amount' => 120.00,
        'paid_amount' => 0.00,
        'status' => 'unpaid',
        'due_date' => Carbon::today()->addDays(5),
    ]);

    InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'order_id' => $order->id,
        'description' => 'Yearly Hosting Renewal',
        'amount' => 120.00,
    ]);

    // 1. Record payment -> triggers auto-renewal (+1 Year)
    $paymentService = app(PaymentService::class);
    $payment = $paymentService->recordPayment($invoice, 120.00, 'bank_transfer');

    expect($invoice->fresh()->status)->toBe('paid');
    $expectedRenewedExpiry = $initialExpiry->copy()->addYear();
    expect($order->fresh()->expiry_date->format('Y-m-d'))->toBe($expectedRenewedExpiry->format('Y-m-d'));
    expect($order->fresh()->status)->toBe('active');

    // 2. Void payment -> rolls back expiry date (-1 Year) and reverts status back to expiring_soon
    $response = $this->delete(route('payments.destroy', $payment));

    $response->assertRedirect();
    expect($invoice->fresh()->status)->toBe('unpaid');
    expect($invoice->fresh()->paid_amount)->toEqual(0.00);
    expect($order->fresh()->expiry_date->format('Y-m-d'))->toBe($initialExpiry->format('Y-m-d'));
    expect($order->fresh()->status)->toBe('expiring_soon');

    // 3. Verify audit log entry in admin_activity_logs
    $auditLog = AdminActivityLog::where('action', 'void_payment')->latest('id')->first();
    expect($auditLog)->not->toBeNull();
    expect($auditLog->user_id)->toBe($this->superAdmin->id);
    expect($auditLog->details['invoice_number'])->toBe('INV-RENEW-001');
    expect($auditLog->details['amount_reversed'])->toEqual(120.00);
});
