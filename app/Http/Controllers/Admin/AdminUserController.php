<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminUserRequest;
use App\Http\Requests\Admin\UpdateAdminUserRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminUserController extends Controller
{
    /**
     * Display a listing of admin users.
     */
    public function index(): View
    {
        $users = User::latest()->paginate(15);

        return view('admin.users.index', compact('users'));
    }

    /**
     * Store a newly created admin user in storage.
     */
    public function store(StoreAdminUserRequest $request): RedirectResponse
    {
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'status' => $request->status,
            'password' => Hash::make($request->password),
        ]);

        ActivityLogger::log('admin_user_created', 'User', $user->id, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
        ], $request);

        return redirect()->route('admin.users.index')
            ->with('status', "Admin user '{$user->name}' created successfully.");
    }

    /**
     * Update the specified admin user in storage.
     */
    public function update(UpdateAdminUserRequest $request, User $user): RedirectResponse
    {
        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'role' => $request->role,
            'status' => $request->status,
        ];

        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);

        ActivityLogger::log('admin_user_updated', 'User', $user->id, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
        ], $request);

        return redirect()->route('admin.users.index')
            ->with('status', "Admin user '{$user->name}' updated successfully.");
    }

    /**
     * Toggle the specified admin user's status between active and disabled.
     */
    public function toggleStatus(User $user): RedirectResponse
    {
        $newStatus = $user->status === 'active' ? 'disabled' : 'active';
        $user->update(['status' => $newStatus]);

        ActivityLogger::log('admin_user_status_toggled', 'User', $user->id, [
            'previous_status' => $user->status === 'active' ? 'disabled' : 'active',
            'new_status' => $newStatus,
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "Status for '{$user->name}' changed to {$newStatus}.");
    }

    /**
     * Remove the specified admin user from storage (soft delete).
     */
    public function destroy(User $user): RedirectResponse
    {
        if (session('user_id') === $user->id) {
            return redirect()->route('admin.users.index')
                ->withErrors(['error' => 'You cannot delete your own active session account.']);
        }

        $userName = $user->name;
        $user->delete();

        ActivityLogger::log('admin_user_deleted', 'User', $user->id, [
            'name' => $userName,
        ]);

        return redirect()->route('admin.users.index')
            ->with('status', "Admin user '{$userName}' deleted successfully.");
    }
}
