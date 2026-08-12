<?php

use App\Models\Client;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::create([
        'name' => 'Audit Admin',
        'email' => 'auditadmin@test.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);
});

test('session fixation protection regenerates session ID on login', function () {
    $user = User::create([
        'name' => 'Security User',
        'email' => 'sec@test.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->get('/login');
    $initialSessionId = session()->getId();

    $response = $this->post('/login', [
        'email' => 'sec@test.com',
        'password' => 'Password123!@#',
    ]);

    $response->assertRedirect(route('dashboard'));
    $newSessionId = session()->getId();

    expect($newSessionId)->not->toBe($initialSessionId)
        ->and(session('user_id'))->toBe($user->id);
});

test('session fingerprint ip and user agent matching prevents session hijacking', function () {
    $user = User::create([
        'name' => 'Fingerprint User',
        'email' => 'fp@test.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'staff_admin',
        'status' => 'active',
    ]);

    // Legitimate session
    $this->withSession([
        'user_id' => $user->id,
        'ip' => '192.168.1.50',
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0)',
    ]);

    // Request with matching IP and User-Agent -> PASS
    $validRes = $this->withServerVariables([
        'REMOTE_ADDR' => '192.168.1.50',
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0)',
    ])->get('/dashboard');
    $validRes->assertStatus(200);

    // Request with hijacked IP -> REJECT & FLUSH SESSION
    $hijackedRes = $this->withServerVariables([
        'REMOTE_ADDR' => '10.0.0.99', // Mismatched IP
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0)',
    ])->get('/dashboard');

    $hijackedRes->assertRedirect('/login');
    $this->assertNull(session('user_id'));
});

test('login brute-force rate-limiting blocks after 5 failed attempts', function () {
    RateLimiter::clear('login_attempt:127.0.0.1');

    for ($i = 1; $i <= 5; $i++) {
        $res = $this->post('/login', [
            'email' => 'attacker@test.com',
            'password' => 'wrongpass',
        ]);
        $res->assertSessionHasErrors('email');
    }

    // 6th attempt blocked by RateLimiter
    $blockedRes = $this->post('/login', [
        'email' => 'attacker@test.com',
        'password' => 'wrongpass',
    ]);

    $blockedRes->assertSessionHasErrors('email');
    $errors = session('errors')->get('email');
    expect($errors[0])->toContain('Too many login attempts');
});

test('disabled admins are blocked instantly by custom auth middleware', function () {
    $disabledUser = User::create([
        'name' => 'Disabled Admin',
        'email' => 'disabled@test.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'staff_admin',
        'status' => 'disabled',
    ]);

    // Active session for user who was subsequently disabled
    $this->withSession([
        'user_id' => $disabledUser->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);

    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
    $this->assertNull(session('user_id'));
});

test('RBAC prevents staff admins from accessing super admin user management or routes', function () {
    $staffUser = User::create([
        'name' => 'Staff Admin',
        'email' => 'staff@test.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'staff_admin',
        'status' => 'active',
    ]);

    $this->withSession([
        'user_id' => $staffUser->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);

    // Staff admin attempts to access /admin/users -> REJECTED to /dashboard
    $response = $this->get('/admin/users');
    $response->assertRedirect(route('dashboard'));
});

test('auto-renewal extends recurring orders expiry_date and resets status to active on full invoice payment', function () {
    $client = Client::create([
        'name' => 'Auto Renewal Client',
        'email' => 'renew@test.com',
        'status' => 'active',
    ]);

    // Monthly recurring order that is expired
    $order = Order::create([
        'client_id' => $client->id,
        'service_name' => 'VPS Server Renewal',
        'service_type' => 'vps',
        'purchase_date' => Carbon::today()->subMonths(3),
        'expiry_date' => Carbon::today()->subDays(2),
        'billing_cycle' => 'monthly',
        'amount' => 150.00,
        'status' => 'expired',
    ]);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-AUTO1',
        'total_amount' => 150.00,
        'paid_amount' => 0.00,
        'status' => 'unpaid',
        'due_date' => Carbon::today()->subDay(),
    ]);

    $invoice->items()->create([
        'order_id' => $order->id,
        'description' => 'VPS Server Renewal Fee',
        'amount' => 150.00,
    ]);

    $paymentService = app(PaymentService::class);
    $paymentService->recordPayment($invoice, 150.00, 'credit_card', 'TXN-AUTO-999', null, $this->user->id);

    $invoice->refresh();
    $order->refresh();

    expect($invoice->status)->toBe('paid')
        ->and($order->status)->toBe('active')
        ->and($order->expiry_date->isFuture())->toBeTrue();
});

test('ledger correctly calculates partial payments and transitions status unpaid -> partially_paid -> paid', function () {
    $client = Client::create([
        'name' => 'Ledger Client',
        'email' => 'ledger@test.com',
        'status' => 'active',
    ]);

    $invoice = Invoice::create([
        'client_id' => $client->id,
        'invoice_number' => 'INV-2026-LEDGER',
        'total_amount' => 500.00,
        'paid_amount' => 0.00,
        'status' => 'unpaid',
        'due_date' => Carbon::today()->addDays(7),
    ]);

    $paymentService = app(PaymentService::class);

    // Initial state
    expect($invoice->status)->toBe('unpaid');

    // Partial payment 1 ($200) -> partially_paid
    $paymentService->recordPayment($invoice, 200.00, 'bank_transfer', 'TXN-L1', null, $this->user->id);
    expect($invoice->fresh()->status)->toBe('partially_paid')
        ->and((float) $invoice->fresh()->paid_amount)->toEqual(200.00);

    // Partial payment 2 ($300) -> paid
    $paymentService->recordPayment($invoice, 300.00, 'cash', 'TXN-L2', null, $this->user->id);
    expect($invoice->fresh()->status)->toBe('paid')
        ->and((float) $invoice->fresh()->paid_amount)->toEqual(500.00);
});

test('xss payload in client name or user input is escaped in HTML output', function () {
    $client = Client::create([
        'name' => '<script>alert("XSS")</script>',
        'company_name' => '<b>Malicious Corp</b>',
        'email' => 'xss@test.com',
        'status' => 'active',
    ]);

    $response = $this->withSession([
        'user_id' => $this->user->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ])->get('/dashboard');

    $response->assertStatus(200);
    // Blade must escape <script> to &lt;script&gt;
    $response->assertSee('&lt;script&gt;alert(&quot;XSS&quot;)&lt;/script&gt;', false);
    $response->assertDontSee('<script>alert("XSS")</script>', false);
});
