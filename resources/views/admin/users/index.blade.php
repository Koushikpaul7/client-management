@extends('layouts.app')

@section('title', 'Admin Users Management - Emm Clients Management System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-extrabold mb-1 tracking-tight">Admin Users Management</h3>
        <p class="text-muted mb-0 fs-7">Create, edit, toggle status, and manage system administrative users.</p>
    </div>
    <button type="button" class="btn btn-brand shadow-sm" data-bs-toggle="modal" data-bs-target="#createAdminModal">
        <i class="bi bi-person-plus-fill me-1.5"></i> Add New Admin
    </button>
</div>

<!-- Data Grid -->
<div class="card card-dashboard overflow-hidden">
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>Admin User</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Last Login</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                @php
                    $initials = strtoupper(substr($user->name, 0, 2));
                    $avatarClasses = ['avatar-indigo', 'avatar-emerald', 'avatar-amber', 'avatar-rose'];
                    $avatarClass = $avatarClasses[$user->id % 4];
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-circle {{ $avatarClass }}">
                                {{ $initials }}
                            </div>
                            <div>
                                <div class="fw-bold" style="color: var(--brand-primary);">{{ $user->name }}</div>
                                <div class="fs-8 text-muted">User ID #{{ $user->id }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="fs-7"><i class="bi bi-envelope text-muted me-1"></i>{{ $user->email }}</td>
                    <td>
                        @if($user->role === 'super_admin')
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fs-8 fw-bold">Super Admin</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Staff Admin</span>
                        @endif
                    </td>
                    <td>
                        @if($user->status === 'active')
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Active</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Disabled</span>
                        @endif
                    </td>
                    <td class="fs-7 text-muted">
                        @if($user->last_login_at)
                            {{ $user->last_login_at->format('M d, Y H:i') }}
                            <div class="fs-8 text-secondary">IP: {{ $user->last_login_ip }}</div>
                        @else
                            Never
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-{{ $user->status === 'active' ? 'warning' : 'success' }} rounded-start-3" title="Toggle Status">
                                    <i class="bi bi-power me-1"></i> {{ $user->status === 'active' ? 'Disable' : 'Activate' }}
                                </button>
                            </form>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editAdminModal{{ $user->id }}" title="Edit User">
                                <i class="bi bi-pencil"></i>
                            </button>
                            @if(session('user_id') !== $user->id)
                            <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this admin user?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger rounded-end-3" title="Delete User">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>

                        <!-- Edit Admin Modal -->
                        <div class="modal fade text-start" id="editAdminModal{{ $user->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form action="{{ route('admin.users.update', $user) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-person-gear me-2 text-primary"></i>Edit Admin User #{{ $user->id }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body pt-3">
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Full Name</label>
                                                <input type="text" name="name" class="form-control" value="{{ old('name', $user->name) }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Email Address</label>
                                                <input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Role</label>
                                                <select name="role" class="form-select" required>
                                                    <option value="staff_admin" {{ old('role', $user->role) === 'staff_admin' ? 'selected' : '' }}>Staff Admin</option>
                                                    <option value="super_admin" {{ old('role', $user->role) === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Status</label>
                                                <select name="status" class="form-select" required>
                                                    <option value="active" {{ old('status', $user->status) === 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="disabled" {{ old('status', $user->status) === 'disabled' ? 'selected' : '' }}>Disabled</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">New Password (leave blank to keep current)</label>
                                                <input type="password" name="password" class="form-control" placeholder="Min 12 chars, upper, lower, number, symbol">
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0">
                                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-brand btn-sm">Save Changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted fs-7">No admin users found.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($users->hasPages())
    <div class="card-footer bg-transparent border-0 py-3">
        {{ $users->links() }}
    </div>
    @endif
</div>

<!-- Create Admin Modal -->
<div class="modal fade" id="createAdminModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('admin.users.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Create New Admin User</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. Jane Doe" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="admin@domain.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Role</label>
                        <select name="role" class="form-select" required>
                            <option value="staff_admin" {{ old('role') === 'staff_admin' ? 'selected' : '' }}>Staff Admin</option>
                            <option value="super_admin" {{ old('role') === 'super_admin' ? 'selected' : '' }}>Super Admin</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="disabled" {{ old('status') === 'disabled' ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Password</label>
                        <input type="password" name="password" class="form-control" placeholder="Min 12 chars, upper, lower, number, symbol" required>
                        <div class="form-text fs-8">Password must contain at least 12 characters, uppercase, lowercase, numbers, and symbols.</div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm">Create Admin User</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
