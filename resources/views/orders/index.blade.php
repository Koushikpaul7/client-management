@extends('layouts.app')

@section('title', 'Order Manager - Emm Clients Management System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-extrabold mb-1 tracking-tight">Order Roster & Lifecycle Manager</h3>
        <p class="text-muted mb-0 fs-7">Assign services, set billing cycles, and monitor automated lifecycle statuses.</p>
    </div>
    <a href="{{ route('orders.create') }}" class="btn btn-brand shadow-sm">
        <i class="bi bi-box-seam-fill me-1.5"></i> Create New Order
    </a>
</div>

<!-- Filter Card -->
<div class="card card-dashboard mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('orders.index') }}" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Search service or client..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="client_id" class="form-select">
                    <option value="">All Clients</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" {{ request('client_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Active</option>
                    <option value="expiring_soon" {{ request('status') === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                    <option value="expired" {{ request('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                    <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                    <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                </select>
            </div>
            <div class="col-md-2">
                <select name="service_type" class="form-select">
                    <option value="">All Service Types</option>
                    <option value="web_dev" {{ request('service_type') === 'web_dev' ? 'selected' : '' }}>Web Dev</option>
                    <option value="shared_hosting" {{ request('service_type') === 'shared_hosting' ? 'selected' : '' }}>Shared Hosting</option>
                    <option value="vps" {{ request('service_type') === 'vps' ? 'selected' : '' }}>VPS</option>
                    <option value="domain" {{ request('service_type') === 'domain' ? 'selected' : '' }}>Domain</option>
                    <option value="monthly_maintenance" {{ request('service_type') === 'monthly_maintenance' ? 'selected' : '' }}>Monthly Maintenance</option>
                    <option value="extra_feature" {{ request('service_type') === 'extra_feature' ? 'selected' : '' }}>Extra Feature</option>
                    <option value="custom" {{ request('service_type') === 'custom' ? 'selected' : '' }}>Custom</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100">Filter</button>
                @if(request()->hasAny(['search', 'client_id', 'status', 'service_type']))
                    <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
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
                    <th>Service Name</th>
                    <th>Client</th>
                    <th>Type</th>
                    <th>Cycle</th>
                    <th>Amount</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $order)
                <tr>
                    <td>
                        <a href="{{ route('orders.show', $order) }}" class="fw-bold text-decoration-none" style="color: var(--brand-primary);">
                            {{ $order->service_name }}
                        </a>
                    </td>
                    <td>
                        @if($order->client)
                            <a href="{{ route('clients.show', $order->client) }}" class="text-decoration-none fw-semibold text-body">
                                {{ $order->client->name }}
                            </a>
                        @else
                            <span class="text-muted fs-7">N/A</span>
                        @endif
                    </td>
                    <td><span class="badge bg-secondary-subtle text-secondary rounded-pill px-2.5 py-1 text-uppercase fs-8 fw-semibold">{{ str_replace('_', ' ', $order->service_type) }}</span></td>
                    <td><span class="badge bg-info-subtle text-info rounded-pill px-2.5 py-1 text-capitalize fs-8 fw-semibold">{{ str_replace('_', ' ', $order->billing_cycle) }}</span></td>
                    <td class="fw-bold text-primary">BDT {{ number_format($order->amount, 2) }}</td>
                    <td class="fs-7">
                        @if($order->expiry_date)
                            {{ $order->expiry_date->format('M d, Y') }}
                        @else
                            <span class="text-muted">&mdash;</span>
                        @endif
                    </td>
                    <td>
                        @if($order->status === 'active')
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Active</span>
                        @elseif($order->status === 'expiring_soon')
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Expiring Soon</span>
                        @elseif($order->status === 'expired')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Expired</span>
                        @elseif($order->status === 'suspended')
                            <span class="badge bg-dark-subtle text-dark border border-dark-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Suspended</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1 fs-8 fw-semibold">Cancelled</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-primary rounded-start-3" title="View Details"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('orders.edit', $order) }}" class="btn btn-outline-secondary" title="Edit Order"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('orders.toggle-status', $order) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-{{ $order->status === 'suspended' ? 'success' : 'warning' }}" title="{{ $order->status === 'suspended' ? 'Reactivate Service' : 'Suspend Service' }}">
                                    <i class="bi bi-power"></i>
                                </button>
                            </form>
                            <form action="{{ route('orders.destroy', $order) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this order?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger rounded-end-3" title="Delete Order">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-4 text-muted fs-7">No orders found matching your filters.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($orders->hasPages())
    <div class="card-footer bg-transparent border-0 py-3">
        {{ $orders->links() }}
    </div>
    @endif
</div>
@endsection
