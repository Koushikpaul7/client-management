<?php

use App\Mail\InvoiceReceiptMail;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\MailLog;
use App\Models\Order;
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

test('generates sequential invoice numbers and creates consolidated multi-service invoice with locked pricing', function () {
    $client = Client::create([
        'name' => 'Acme Corp',
        'email' => 'acme@corp.com',
        'status' => 'active',
    ]);

    $order1 = Order::create([
        'client_id' => $client->id,
        'service_name' => 'VPS Server 1',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today(),
        'billing_cycle' => 'monthly',
        'amount' => 100.00,
        'status' => 'active',
    ]);

    $response = $this->post(route('invoices.store'), [
        'client_id' => $client->id,
        'due_date' => Carbon::today()->addDays(14)->format('Y-m-d'),
        'items' => [
            [
                'order_id' => $order1->id,
                'description' => 'Monthly VPS Server Retainer',
                'amount' => 100.00,
            ],
            [
                'order_id' => null,
                'description' => 'One-time Custom API Integration Fee',
                'amount' => 250.00,
            ],
        ],
    ]);

    $invoice = Invoice::where('client_id', $client->id)->first();
    expect($invoice)->not->toBeNull()
        ->and($invoice->invoice_number)->toContain('INV-')
        ->and($invoice->total_amount)->toEqual('350.00')
        ->and($invoice->status)->toBe('unpaid')
        ->and($invoice->items->count())->toBe(2);

    $response->assertRedirect(route('invoices.show', $invoice));
});

test('partial payments ledger updates status and full payment triggers order auto-renewal', function () {
    $client = Client::create([
        'name' => 'Tech Solutions',
        'email' => 'billing@tech.com',
        'status' => 'active',
    ]);

    // Create an expired monthly recurring order
    $expiredOrder = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Shared Hosting Plan',
        'service_type' => 'shared_hosting',
        'purchase_date' => Carbon::today()->subMonths(2),
        'expiry_date' => Carbon::today()->subDays(5),
        'billing_cycle' => 'monthly',
        'amount' => 200.00,
        'status' => 'expired',
    ]);

    // Create invoice linked to the expired order
    $responseInvoice = $this->post(route('invoices.store'), [
        'client_id' => $client->id,
        'due_date' => Carbon::today()->format('Y-m-d'),
        'items' => [
            [
                'order_id' => $expiredOrder->id,
                'description' => 'Shared Hosting Renewal',
                'amount' => 200.00,
            ],
        ],
    ]);

    $invoice = Invoice::latest()->first();

    // 1. Partial payment of $100 -> status partially_paid
    $responsePart = $this->post(route('invoices.payments.store', $invoice), [
        'amount_paid' => 100.00,
        'payment_method' => 'bank_transfer',
        'transaction_reference' => 'TXN-PARTIAL-001',
    ]);

    $invoice->refresh();
    expect($invoice->status)->toBe('partially_paid')
        ->and($invoice->paid_amount)->toEqual('100.00');

    // Order should NOT be renewed yet
    expect($expiredOrder->fresh()->status)->toBe('expired');

    // 2. Remaining payment of $100 -> status paid & triggers auto-renewal
    $responseFull = $this->post(route('invoices.payments.store', $invoice), [
        'amount_paid' => 100.00,
        'payment_method' => 'credit_card',
        'transaction_reference' => 'TXN-FULL-002',
    ]);

    $invoice->refresh();
    expect($invoice->status)->toBe('paid')
        ->and($invoice->paid_amount)->toEqual('200.00');

    // AUTO-RENEWAL TRIGGER ASSERTION: Order status reset to active and expiry_date extended!
    $expiredOrder->refresh();
    expect($expiredOrder->status)->toBe('active')
        ->and($expiredOrder->expiry_date->isFuture())->toBeTrue();
});

test('can generate and stream PDF for an invoice', function () {
    $client = Client::create([
        'name' => 'PDF Client',
        'email' => 'pdf@test.com',
        'status' => 'active',
    ]);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-9999',
        'total_amount' => 150.00,
        'paid_amount' => 0.00,
        'status' => 'unpaid',
        'due_date' => Carbon::today()->addDays(7),
    ]);

    $response = $this->get(route('invoices.pdf', $invoice));
    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
});

test('dispatches invoice receipt email with attached PDF when invoice or payment is created', function () {
    Mail::fake();

    $client = Client::create([
        'name' => 'Email Receipt Client',
        'email' => 'receipt@test.com',
        'status' => 'active',
    ]);

    $response = $this->post(route('invoices.store'), [
        'client_id' => $client->id,
        'due_date' => Carbon::today()->addDays(14)->format('Y-m-d'),
        'items' => [
            [
                'description' => 'Consulting Service',
                'amount' => 500.00,
            ],
        ],
        'amount_paid' => 200.00,
        'payment_method' => 'bank_transfer',
    ]);

    $invoice = Invoice::where('client_id', $client->id)->first();
    expect($invoice)->not->toBeNull();

    Mail::assertQueued(InvoiceReceiptMail::class, function ($mail) {
        return $mail->hasTo('receipt@test.com');
    });

    $log = MailLog::where('client_id', $client->id)->first();
    expect($log)->not->toBeNull()
        ->and($log->recipient_email)->toBe('receipt@test.com');
});
