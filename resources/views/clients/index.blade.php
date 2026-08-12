@extends('layouts.app')

@section('title', 'Client Directory - Emm Clients Management System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-extrabold mb-1 tracking-tight">Client Directory</h3>
        <p class="text-muted mb-0 fs-7">Manage client accounts, billing profiles, and contact rosters.</p>
    </div>
    <button type="button" class="btn btn-brand shadow-sm" data-bs-toggle="modal" data-bs-target="#createClientModal">
        <i class="bi bi-person-plus-fill me-1.5"></i> Add New Client
    </button>
</div>

<!-- Filter Card -->
<div class="card card-dashboard mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('clients.index') }}" class="row g-2 align-items-center">
            <div class="col-md-6 col-lg-5">
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search client name, email, company..." value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-4 col-lg-3">
                <select name="status" class="form-select">
                    <option value="">All Account Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="inactive" {{ request('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100">Filter</button>
                @if(request()->hasAny(['search', 'status']))
                    <a href="{{ route('clients.index') }}" class="btn btn-outline-secondary" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
                @endif
            </div>
        </form>
    </div>
</div>

<!-- Data Grid -->
<div class="card card-dashboard overflow-hidden">
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>Client Profile</th>
                    <th>Company</th>
                    <th>Contact Info</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($clients as $client)
                @php
                    $initials = strtoupper(substr($client->name, 0, 2));
                    $avatarClasses = ['avatar-indigo', 'avatar-emerald', 'avatar-amber', 'avatar-rose'];
                    $avatarClass = $avatarClasses[$client->id % 4];
                @endphp
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-3">
                            <div class="avatar-circle {{ $avatarClass }}">
                                {{ $initials }}
                            </div>
                            <div>
                                <a href="{{ route('clients.show', $client) }}" class="fw-bold text-decoration-none" style="color: var(--brand-primary);">
                                    {{ $client->name }}
                                </a>
                                <div class="fs-8 text-muted">Client ID #{{ $client->id }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="fw-semibold">{{ $client->company_name ?? 'N/A' }}</td>
                    <td>
                        <div class="fs-7"><i class="bi bi-envelope text-muted me-1.5"></i>{{ $client->email }}</div>
                        @if($client->phone)
                            <div class="fs-7 text-muted"><i class="bi bi-telephone text-muted me-1.5"></i>{{ $client->phone }}</div>
                        @endif
                    </td>
                    <td>
                        @if($client->status === 'active')
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fs-7 fw-semibold">Active</span>
                        @elseif($client->status === 'inactive')
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fs-7 fw-semibold">Inactive</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fs-7 fw-semibold">Suspended</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('clients.show', $client) }}" class="btn btn-outline-primary rounded-start-3" title="View Profile">
                                <i class="bi bi-eye me-1"></i> Profile
                            </a>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editClientModal{{ $client->id }}" title="Edit Client">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('clients.destroy', $client) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this client?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger rounded-end-3" title="Delete Client">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>

                        <!-- Edit Client Modal -->
                        <div class="modal fade text-start" id="editClientModal{{ $client->id }}" tabindex="-1">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <form action="{{ route('clients.update', $client) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-pencil-square me-2 text-primary"></i>Edit Client #{{ $client->id }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body row g-3 pt-3">
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Full Name</label>
                                                <input type="text" name="name" class="form-control" value="{{ old('name', $client->name) }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Company Name</label>
                                                <input type="text" name="company_name" class="form-control" value="{{ old('company_name', $client->company_name) }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Email Address</label>
                                                <input type="email" name="email" class="form-control" value="{{ old('email', $client->email) }}" required>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Phone Number</label>
                                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $client->phone) }}">
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Status</label>
                                                <select name="status" class="form-select" required>
                                                    <option value="active" {{ old('status', $client->status) === 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="inactive" {{ old('status', $client->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                                                    <option value="suspended" {{ old('status', $client->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label small fw-semibold">Billing Address</label>
                                                <textarea name="billing_address" class="form-control" rows="2">{{ old('billing_address', $client->billing_address) }}</textarea>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label small fw-semibold">Notes</label>
                                                <textarea name="notes" class="form-control" rows="2">{{ old('notes', $client->notes) }}</textarea>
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
                    <td colspan="5" class="text-center py-4 text-muted fs-7">No clients found matching your query.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($clients->hasPages())
    <div class="card-footer bg-transparent border-0 py-3">
        {{ $clients->links() }}
    </div>
    @endif
</div>

<!-- Create Client Modal -->
<div class="modal fade" id="createClientModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form action="{{ route('clients.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-person-plus me-2 text-primary"></i>Add New Client Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body row g-3 pt-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Full Name</label>
                        <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g. John Smith" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Company Name</label>
                        <input type="text" name="company_name" class="form-control" value="{{ old('company_name') }}" placeholder="Acme Solutions Ltd.">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Email Address</label>
                        <input type="email" name="email" class="form-control" value="{{ old('email') }}" placeholder="john@acme.com" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Phone Number</label>
                        <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="+1 (555) 019-2834">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ old('status') === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Billing Address</label>
                        <textarea name="billing_address" class="form-control" rows="2" placeholder="Street, City, Country">{{ old('billing_address') }}</textarea>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Notes</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="Internal notes about client preferences or billing setup">{{ old('notes') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm">Create Client Account</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
