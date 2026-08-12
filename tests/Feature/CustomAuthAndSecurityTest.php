<?php

use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

uses(RefreshDatabase::class);

test('login page is accessible and displays CSRF form', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('Welcome Back');
    $response->assertHeader('X-Frame-Options', 'DENY');
    $response->assertHeader('X-Content-Type-Options', 'nosniff');
});

test('successful login regenerates session, sets fingerprint, updates last_login_at, and logs activity', function () {
    $user = User::create([
        'name' => 'Super Admin',
        'email' => 'admin@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $response = $this->post('/login', [
        'email' => 'admin@emm.com',
        'password' => 'Password123!@#',
    ], [
        'REMOTE_ADDR' => '192.168.1.100',
        'HTTP_USER_AGENT' => 'TestBrowser/1.0',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertEquals($user->id, session('user_id'));
    $this->assertEquals('192.168.1.100', session('ip'));
    $this->assertEquals('TestBrowser/1.0', session('user_agent'));

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull()
        ->and($user->last_login_ip)->toBe('192.168.1.100');

    expect(AdminActivityLog::where('action', 'user_login')->count())->toBe(1);
});

test('disabled user login is rejected', function () {
    User::create([
        'name' => 'Disabled Staff',
        'email' => 'disabled@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'staff_admin',
        'status' => 'disabled',
    ]);

    $response = $this->post('/login', [
        'email' => 'disabled@emm.com',
        'password' => 'Password123!@#',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertNull(session('user_id'));
});

test('brute-force rate limiting blocks user after 5 failed login attempts', function () {
    RateLimiter::clear('login_attempt:127.0.0.1');

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'email' => 'wrong@emm.com',
            'password' => 'wrongpass',
        ]);
    }

    $response = $this->post('/login', [
        'email' => 'wrong@emm.com',
        'password' => 'wrongpass',
    ]);

    $response->assertSessionHasErrors('email');
    $errors = session('errors')->get('email');
    expect($errors[0])->toContain('Too many login attempts');
});

test('custom auth middleware rejects requests without session or with mismatched fingerprint', function () {
    $user = User::create([
        'name' => 'Staff Admin',
        'email' => 'staff@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'staff_admin',
        'status' => 'active',
    ]);

    // Unauthenticated request
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');

    // Mismatched IP fingerprint (simulating session hijacking attempt)
    session([
        'user_id' => $user->id,
        'ip' => '10.0.0.1',
        'user_agent' => 'LegitBrowser/1.0',
    ]);

    $hijackResponse = $this->withServerVariables([
        'REMOTE_ADDR' => '10.0.0.99', // Different IP
        'HTTP_USER_AGENT' => 'LegitBrowser/1.0',
    ])->get('/dashboard');

    $hijackResponse->assertRedirect('/login');
    expect(AdminActivityLog::where('action', 'session_hijack_suspected')->count())->toBe(1);
});

test('check role middleware restricts staff admin from accessing super admin routes', function () {
    $staff = User::create([
        'name' => 'Staff Admin',
        'email' => 'staff@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'staff_admin',
        'status' => 'active',
    ]);

    $super = User::create([
        'name' => 'Super Admin',
        'email' => 'super@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    // Staff admin blocked from /admin/users
    $this->withSession([
        'user_id' => $staff->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);
    $responseStaff = $this->get('/admin/users');
    $responseStaff->assertRedirect('/dashboard');

    // Super admin allowed on /admin/users
    $this->withSession([
        'user_id' => $super->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);
    $responseSuper = $this->get('/admin/users');
    $responseSuper->assertStatus(200);
    $responseSuper->assertSee('Admin Users Management');
});

test('super admin can create, update, toggle status, and delete admin users', function () {
    $super = User::create([
        'name' => 'Super Admin',
        'email' => 'super@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->withSession([
        'user_id' => $super->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);

    // Test creating admin user with valid password
    $responseStore = $this->post('/admin/users', [
        'name' => 'New Staff',
        'email' => 'newstaff@emm.com',
        'role' => 'staff_admin',
        'status' => 'active',
        'password' => 'SecurePass123!#$',
    ]);
    $responseStore->assertRedirect(route('admin.users.index'));

    $newStaff = User::where('email', 'newstaff@emm.com')->first();
    expect($newStaff)->not->toBeNull()
        ->and($newStaff->name)->toBe('New Staff');

    // Test toggling status
    $this->patch(route('admin.users.toggle-status', $newStaff));
    expect($newStaff->fresh()->status)->toBe('disabled');

    // Test updating admin
    $this->put(route('admin.users.update', $newStaff), [
        'name' => 'Updated Staff Name',
        'email' => 'newstaff@emm.com',
        'role' => 'staff_admin',
        'status' => 'active',
    ]);
    expect($newStaff->fresh()->name)->toBe('Updated Staff Name');

    // Test deleting admin
    $this->delete(route('admin.users.destroy', $newStaff));
    expect(User::find($newStaff->id))->toBeNull()
        ->and(User::withTrashed()->find($newStaff->id))->not->toBeNull();
});

test('admin creation enforces strict password strength rules', function () {
    $super = User::create([
        'name' => 'Super Admin',
        'email' => 'super@emm.com',
        'password' => Hash::make('Password123!@#'),
        'role' => 'super_admin',
        'status' => 'active',
    ]);

    $this->withSession([
        'user_id' => $super->id,
        'ip' => '127.0.0.1',
        'user_agent' => 'Symfony',
    ]);

    // Weak password (too short, no special char)
    $responseWeak = $this->post('/admin/users', [
        'name' => 'Weak Staff',
        'email' => 'weak@emm.com',
        'role' => 'staff_admin',
        'status' => 'active',
        'password' => 'short123',
    ]);

    $responseWeak->assertSessionHasErrors('password');
});
