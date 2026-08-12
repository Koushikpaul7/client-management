@extends('layouts.app')

@section('title', 'Command Center - eMythMakers Clients Management')

@section('content')
<!-- Executive KPI Panel Grid -->
<div class="row g-4 mb-4">
    <!-- Card 1: Outstanding Dues (Dark Navy Border Accent + Soft Red Warning) -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-dashboard p-3 h-100" style="border-left: 4px solid #0b132b !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase text-muted fw-bold fs-7 tracking-wider">Outstanding Dues</span>
                    <h3 class="fw-extrabold text-danger mb-0 mt-1">BDT {{ number_format($outstandingDues, 2) }}</h3>
                    <span class="text-muted fs-7"><i class="bi bi-arrow-up-right text-danger me-1"></i>Unpaid & Overdue Invoices</span>
                </div>
                <div class="icon-box bg-danger-subtle text-danger">
                    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 2: Expiring Services (Warm Amber Accent) -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-dashboard p-3 h-100" style="border-left: 4px solid #f59e0b !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase text-muted fw-bold fs-7 tracking-wider">Expiring (30 Days)</span>
                    <h3 class="fw-extrabold text-warning mb-0 mt-1">{{ $expiringServicesCount }} Services</h3>
                    <span class="text-muted fs-7"><i class="bi bi-clock-history me-1"></i>Renewal notices pending</span>
                </div>
                <div class="icon-box" style="background: #fef3c7; color: #b45309;">
                    <i class="bi bi-calendar-event-fill fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 3: Expected Monthly Revenue (Emerald Green Accent) -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-dashboard p-3 h-100" style="border-left: 4px solid #10b981 !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase text-muted fw-bold fs-7 tracking-wider">Expected Monthly Rev</span>
                    <h3 class="fw-extrabold text-success mb-0 mt-1">BDT {{ number_format($expectedMonthlyRevenue, 2) }}</h3>
                    <span class="text-muted fs-7"><i class="bi bi-graph-up-arrow text-success me-1"></i>Normalized Monthly MRR</span>
                </div>
                <div class="icon-box" style="background: #d1fae5; color: #047857;">
                    <i class="bi bi-currency-dollar fs-5"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- Card 4: Active Roster -->
    <div class="col-xl-3 col-md-6">
        <div class="card card-dashboard p-3 h-100" style="border-left: 4px solid #0b132b !important;">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <span class="text-uppercase text-muted fw-bold fs-7 tracking-wider">Active Clients & Services</span>
                    <h3 class="fw-extrabold text-primary mb-0 mt-1">{{ $activeClientsCount }} <span class="fs-6 text-muted font-normal">/ {{ $activeServicesCount }} Services</span></h3>
                    <span class="text-muted fs-7"><i class="bi bi-people me-1"></i>Active account roster</span>
                </div>
                <div class="icon-box" style="background: #0b132b; color: #10b981;">
                    <i class="bi bi-people-fill fs-5"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modern Underline Nav Tabs & Search Bar -->
<div class="card card-dashboard mb-4">
    <div class="card-body py-3">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <ul class="nav nav-tabs-bordered">
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'all' ? 'active' : '' }}" href="{{ route('dashboard', array_merge(request()->except('tab', 'page'), ['tab' => 'all'])) }}">
                        All Clients
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'overdue' ? 'active text-danger' : '' }}" href="{{ route('dashboard', array_merge(request()->except('tab', 'page'), ['tab' => 'overdue'])) }}">
                        <i class="bi bi-exclamation-triangle me-1"></i> Overdue Dues
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'expiring_soon' ? 'active text-warning' : '' }}" href="{{ route('dashboard', array_merge(request()->except('tab', 'page'), ['tab' => 'expiring_soon'])) }}">
                        <i class="bi bi-clock me-1"></i> Expiring Soon (30d)
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ $tab === 'active' ? 'active' : '' }}" href="{{ route('dashboard', array_merge(request()->except('tab', 'page'), ['tab' => 'active'])) }}">
                        Active
                    </a>
                </li>
            </ul>

            <form method="GET" action="{{ route('dashboard') }}" class="d-flex gap-2">
                <input type="hidden" name="tab" value="{{ $tab }}">
                <div class="input-group">
                    <span class="input-group-text bg-body-tertiary border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0" placeholder="Search name, email, domain, IP..." value="{{ $search }}">
                    <button type="submit" class="btn btn-emm-primary">Search</button>
                    @if($search)
                        <a href="{{ route('dashboard', ['tab' => $tab]) }}" class="btn btn-outline-secondary" title="Clear Search"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Action Form & Frameless Data Table -->
<form action="{{ route('bulk-actions.execute') }}" method="POST" id="bulkForm">
    @csrf
    <!-- Bulk Operations Toolbar -->
    <div class="card card-dashboard mb-3 p-2 bg-body-tertiary d-none" id="bulkToolbar">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 px-2">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-primary rounded-pill fs-6" id="selectedCountBadge">0</span>
                <span class="fw-semibold small">Client(s) Selected</span>
            </div>
            <div class="d-flex gap-2">
                <button type="submit" name="action" value="bulk_send_payment_reminders" class="btn btn-danger btn-sm shadow-sm rounded-3" onclick="return confirm('Send payment reminders to selected clients?');">
                    <i class="bi bi-envelope-exclamation-fill me-1"></i> Bulk Send Payment Reminders
                </button>
                <button type="submit" name="action" value="bulk_send_expiry_warnings" class="btn btn-warning btn-sm text-dark shadow-sm rounded-3" onclick="return confirm('Send 30d expiry warning mails to selected clients?');">
                    <i class="bi bi-clock-history me-1"></i> Bulk Send Expiry Warnings
                </button>
                <button type="submit" name="action" value="bulk_suspend_services" class="btn btn-dark btn-sm shadow-sm rounded-3" onclick="return confirm('Suspend all active services for selected clients?');">
                    <i class="bi bi-pause-circle-fill me-1"></i> Bulk Suspend Services
                </button>
            </div>
        </div>
    </div>

    <!-- Data Grid with Proportional Column Width Ratios & Natural Text Wrapping -->
    <div class="card card-dashboard overflow-hidden">
        <div class="table-responsive">
            <table class="table table-custom w-100" style="table-layout: fixed;">
                <thead>
                    <tr>
                        <th style="width: 3%;" class="text-center py-3 px-2 align-top">
                            <input type="checkbox" class="form-check-input" id="selectAllCheckbox">
                        </th>
                        <th style="width: 25%;" class="py-3 px-2 align-top">Client Info</th>
                        <th style="width: 27%;" class="py-3 px-2 align-top">Active Services</th>
                        <th style="width: 14%;" class="py-3 px-2 align-top">Outstanding Balance</th>
                        <th style="width: 20%;" class="py-3 px-2 align-top">Expiry Warnings</th>
                        <th style="width: 11%;" class="text-end py-3 px-2 align-top">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($clients as $client)
                    @php
                        $unpaidInvoices = $client->invoices->whereIn('status', ['unpaid', 'partially_paid', 'overdue']);
                        $clientDues = $unpaidInvoices->sum(fn($inv) => max(0, $inv->total_amount - $inv->paid_amount));
                        $expiringOrders = $client->orders->whereIn('status', ['expiring_soon', 'expired']);
                        $initials = strtoupper(substr($client->name, 0, 2));
                    @endphp
                    <tr>
                        <td class="text-center py-3 px-2 align-top">
                            <input type="checkbox" name="client_ids[]" value="{{ $client->id }}" class="form-check-input client-checkbox">
                        </td>
                        <td class="py-3 px-2 align-top">
                            <div class="d-flex align-items-start gap-2">
                                <div class="avatar-circle avatar-emm shadow-sm">
                                    {{ $initials }}
                                </div>
                                <div class="text-wrap text-break">
                                    <a href="{{ route('clients.show', $client) }}" class="fw-bold text-decoration-none d-block" style="color: var(--emm-navy-deep);">
                                        {{ $client->name }}
                                    </a>
                                    @if($client->company_name)
                                        <div class="fs-7 text-muted">{{ $client->company_name }}</div>
                                    @endif
                                    <div class="fs-7 text-secondary"><i class="bi bi-envelope me-1"></i>{{ $client->email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="py-3 px-2 align-top">
                            <div class="d-flex flex-wrap gap-1">
                                @forelse($client->orders as $order)
                                    <a href="{{ route('orders.show', $order) }}" class="badge bg-body-tertiary text-body border text-decoration-none rounded-2 px-2.5 py-1.5 text-wrap text-break d-inline-block text-start">
                                        {{ $order->service_name }}
                                        <span class="fw-bold ms-1" style="color: var(--emm-green-text);">BDT {{ number_format($order->amount, 2) }}</span>
                                        <span class="text-muted fs-8">({{ str_replace('_', ' ', $order->billing_cycle) }})</span>
                                    </a>
                                @empty
                                    <span class="text-muted fs-7">No active orders</span>
                                @endforelse
                            </div>
                        </td>
                        <td class="py-3 px-2 align-top">
                            @if($clientDues > 0)
                                @if($unpaidInvoices->where('status', 'overdue')->count() > 0)
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1.5 fs-7 fw-bold text-wrap text-break d-inline-block">
                                        BDT {{ number_format($clientDues, 2) }} (Overdue)
                                    </span>
                                @else
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2.5 py-1.5 fs-7 fw-bold text-wrap text-break d-inline-block">
                                        BDT {{ number_format($clientDues, 2) }} Unpaid
                                    </span>
                                @endif
                            @else
                                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2.5 py-1.5 fs-7">
                                    BDT 0.00 (Clear)
                                </span>
                            @endif
                        </td>
                        <td class="py-3 px-2 align-top">
                            <div class="d-flex flex-wrap gap-1">
                                @if($expiringOrders->count() > 0)
                                    @foreach($expiringOrders as $expOrder)
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-2 px-2.5 py-1.5 fs-7 text-wrap text-break d-inline-block text-start">
                                            <i class="bi bi-clock me-1"></i> {{ $expOrder->service_name }}: {{ $expOrder->expiry_date ? $expOrder->expiry_date->diffForHumans() : 'Expiring' }}
                                        </span>
                                    @endforeach
                                @else
                                    <span class="text-muted fs-7">No expirations</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-end py-3 px-2 align-top">
                            <div class="btn-group btn-group-sm" role="group">
                                <a href="{{ route('orders.create', ['client_id' => $client->id]) }}" class="btn btn-outline-success border-0 rounded-circle p-1.5" title="Add Order">
                                    <i class="bi bi-plus-circle fs-6"></i>
                                </a>
                                <a href="{{ route('clients.show', $client) }}" class="btn btn-outline-secondary border-0 rounded-circle p-1.5" title="Send Mail / Profile">
                                    <i class="bi bi-envelope fs-6"></i>
                                </a>
                                <a href="{{ route('invoices.create', ['client_id' => $client->id]) }}" class="btn btn-outline-success border-0 rounded-circle p-1.5" title="Generate Invoice">
                                    <i class="bi bi-file-earmark-plus fs-6"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted fs-7">No clients found matching command center query filters.</td>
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
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        const clientCheckboxes = document.querySelectorAll('.client-checkbox');
        const bulkToolbar = document.getElementById('bulkToolbar');
        const selectedCountBadge = document.getElementById('selectedCountBadge');

        function updateToolbarState() {
            const checkedCount = document.querySelectorAll('.client-checkbox:checked').length;
            selectedCountBadge.textContent = checkedCount;

            if (checkedCount > 0) {
                bulkToolbar.classList.remove('d-none');
            } else {
                bulkToolbar.classList.add('d-none');
            }
        }

        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', () => {
                clientCheckboxes.forEach(cb => {
                    cb.checked = selectAllCheckbox.checked;
                });
                updateToolbarState();
            });
        }

        clientCheckboxes.forEach(cb => {
            cb.addEventListener('change', () => {
                if (!cb.checked && selectAllCheckbox) {
                    selectAllCheckbox.checked = false;
                }
                updateToolbarState();
            });
        });
    });
</script>
@endpush
@endsection
