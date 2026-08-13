<?php

use App\Models\Client;
use App\Models\CustomField;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Order;
use App\Models\OrderCustomValue;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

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

test('can create dynamic custom fields and store encrypted credentials', function () {
    $response = $this->post(route('custom-fields.store'), [
        'field_label' => 'Server Root Password',
        'field_type' => 'encrypted_password',
        'is_required' => 1,
    ]);

    $response->assertRedirect(route('custom-fields.index'));
    $customField = CustomField::where('field_label', 'Server Root Password')->first();
    expect($customField)->not->toBeNull()
        ->and($customField->field_type)->toBe('encrypted_password');

    $client = Client::create([
        'name' => 'Acme Corp',
        'email' => 'acme@test.com',
        'status' => 'active',
    ]);

    $order = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Dedicated Server #1',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today(),
        'billing_cycle' => 'monthly',
        'amount' => 199.99,
        'status' => 'active',
    ]);

    $orderService = app(OrderService::class);
    $orderService->saveCustomValues($order, [
        $customField->id => 'SuperSecretRootPass99!',
    ]);

    $customVal = OrderCustomValue::where('order_id', $order->id)->where('custom_field_id', $customField->id)->first();
    expect($customVal)->not->toBeNull();

    // Verify decryption endpoint
    $decryptResponse = $this->get(route('order-custom-values.decrypt', $customVal));
    $decryptResponse->assertStatus(200);
    $decryptResponse->assertJsonFragment([
        'id' => $customVal->id,
        'value' => 'SuperSecretRootPass99!',
    ]);
});

test('client operations CRUD and profile view with unpaid dues calculation', function () {
    // Create client
    $storeResponse = $this->post(route('clients.store'), [
        'name' => 'Global Tech',
        'company_name' => 'Global Tech Solutions',
        'email' => 'billing@globaltech.com',
        'phone' => '+1555123456',
        'status' => 'active',
    ]);

    $client = Client::where('email', 'billing@globaltech.com')->first();
    expect($client)->not->toBeNull();
    $storeResponse->assertRedirect(route('clients.show', $client));

    // Create an unpaid invoice with invoice item and payment record
    $invoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-TEST-001',
        'total_amount' => 1000.00,
        'paid_amount' => 200.00,
        'status' => 'partially_paid',
        'due_date' => Carbon::today()->addDays(7),
    ]);

    InvoiceItem::create([
        'invoice_id' => $invoice->id,
        'description' => 'Global Tech Maintenance',
        'amount' => 1000.00,
    ]);

    Payment::create([
        'invoice_id' => $invoice->id,
        'amount_paid' => 200.00,
        'payment_method' => 'bank_transfer',
        'payment_date' => now(),
        'created_by_user_id' => $this->user->id,
    ]);

    // View profile
    $showResponse = $this->get(route('clients.show', $client));
    $showResponse->assertStatus(200);
    $showResponse->assertSee('Global Tech');
    $showResponse->assertSee('$800.00'); // Total unpaid dues (1000 - 200)

    // Update client
    $this->put(route('clients.update', $client), [
        'name' => 'Global Tech Inc.',
        'email' => 'billing@globaltech.com',
        'status' => 'active',
    ]);

    expect($client->fresh()->name)->toBe('Global Tech Inc.');
});

test('order service recalculates statuses based on billing cycle and expiry thresholds', function () {
    $client = Client::create([
        'name' => 'Test Client',
        'email' => 'test@client.com',
        'status' => 'active',
    ]);

    $orderService = app(OrderService::class);

    // 1. One-Time billing cycle -> stays active
    $oneTimeOrder = Order::create([
        'client_id' => $client->id,
        'service_name' => 'One-time Web Setup',
        'service_type' => 'web_dev',
        'purchase_date' => Carbon::today()->subMonths(2),
        'expiry_date' => Carbon::today()->subMonth(),
        'billing_cycle' => 'one_time',
        'amount' => 500.00,
        'status' => 'active',
    ]);
    $orderService->recalculateStatus($oneTimeOrder);
    expect($oneTimeOrder->fresh()->status)->toBe('active');

    // 2. Expiry in 15 days -> expiring_soon
    $expiringOrder = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Monthly Hosting',
        'service_type' => 'shared_hosting',
        'purchase_date' => Carbon::today()->subMonth(),
        'expiry_date' => Carbon::today()->addDays(15),
        'billing_cycle' => 'monthly',
        'amount' => 20.00,
        'status' => 'active',
    ]);
    $orderService->recalculateStatus($expiringOrder);
    expect($expiringOrder->fresh()->status)->toBe('expiring_soon');

    // 3. Expired 3 days ago -> expired
    $expiredOrder = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Domain Name Renewal',
        'service_type' => 'domain',
        'purchase_date' => Carbon::today()->subYear(),
        'expiry_date' => Carbon::today()->subDays(3),
        'billing_cycle' => 'yearly',
        'amount' => 15.00,
        'status' => 'active',
    ]);
    $orderService->recalculateStatus($expiredOrder);
    expect($expiredOrder->fresh()->status)->toBe('expired');

    // 4. Expired 10 days ago -> suspended
    $suspendedOrder = Order::create([
        'client_id' => $client->id,
        'service_name' => 'VPS Instance #2',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today()->subYear(),
        'expiry_date' => Carbon::today()->subDays(10),
        'billing_cycle' => 'monthly',
        'amount' => 50.00,
        'status' => 'active',
    ]);
    $orderService->recalculateStatus($suspendedOrder);
    expect($suspendedOrder->fresh()->status)->toBe('suspended');
});

test('can manually toggle order status between active and suspended', function () {
    $client = Client::create([
        'name' => 'Sample Client',
        'email' => 'sample@client.com',
        'status' => 'active',
    ]);

    $order = Order::create([
        'client_id' => $client->id,
        'service_name' => 'Managed Maintenance',
        'service_type' => 'monthly_maintenance',
        'purchase_date' => Carbon::today(),
        'expiry_date' => Carbon::today()->addMonth(),
        'billing_cycle' => 'monthly',
        'amount' => 100.00,
        'status' => 'active',
    ]);

    $response = $this->patch(route('orders.toggle-status', $order));
    expect($order->fresh()->status)->toBe('suspended');

    $responseReactivate = $this->patch(route('orders.toggle-status', $order));
    expect($order->fresh()->status)->toBe('active');
});
