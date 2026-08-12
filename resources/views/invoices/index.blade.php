@extends('layouts.app')

@section('title', 'Invoices & Billing Ledger - Emm Clients Management System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-extrabold mb-1 tracking-tight">Invoicing & Billing Ledger</h3>
        <p class="text-muted mb-0 fs-7">Manage consolidated invoices, track partial payments, and issue PDF receipts.</p>
    </div>
    <a href="{{ route('invoices.create') }}" class="btn btn-brand shadow-sm">
        <i class="bi bi-file-earmark-plus-fill me-1.5"></i> Generate Invoice
    </a>
</div>

<!-- Filter Card -->
<div class="card card-dashboard mb-4">
    <div class="card-body py-3">
        <form method="GET" action="{{ route('invoices.index') }}" class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" name="search" class="form-control" placeholder="Search invoice # or client..." value="{{ request('search') }}">
            </div>
            <div class="col-md-3">
                <select name="client_id" class="form-select">
                    <option value="">All Clients</option>
                    @foreach($clients as $c)
                        <option value="{{ $c->id }}" {{ request('client_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <select name="status" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="unpaid" {{ request('status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                    <option value="partially_paid" {{ request('status') === 'partially_paid' ? 'selected' : '' }}>Partially Paid</option>
                    <option value="paid" {{ request('status') === 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="overdue" {{ request('status') === 'overdue' ? 'selected' : '' }}>Overdue</option>
                </select>
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-brand w-100">Filter</button>
                @if(request()->hasAny(['search', 'client_id', 'status']))
                    <a href="{{ route('invoices.index') }}" class="btn btn-outline-secondary" title="Reset Filters"><i class="bi bi-x-lg"></i></a>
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
                    <th>Invoice #</th>
                    <th>Client</th>
                    <th>Due Date</th>
                    <th>Total Amount</th>
                    <th>Paid Amount</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoices as $invoice)
                <tr>
                    <td>
                        <a href="{{ route('invoices.show', $invoice) }}" class="fw-bold text-decoration-none" style="color: var(--brand-primary);">
                            #{{ $invoice->invoice_number }}
                        </a>
                    </td>
                    <td>
                        @if($invoice->client)
                            <a href="{{ route('clients.show', $invoice->client) }}" class="text-decoration-none fw-semibold text-body">
                                {{ $invoice->client->name }}
                            </a>
                        @else
                            <span class="text-muted fs-7">N/A</span>
                        @endif
                    </td>
                    <td class="fs-7">
                        {{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'N/A' }}
                    </td>
                    <td class="fw-bold">BDT {{ number_format($invoice->total_amount, 2) }}</td>
                    <td class="fw-bold text-success">BDT {{ number_format($invoice->paid_amount, 2) }}</td>
                    <td>
                        @if($invoice->status === 'paid')
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Paid</span>
                        @elseif($invoice->status === 'partially_paid')
                            <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Partially Paid</span>
                        @elseif($invoice->status === 'overdue')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Overdue</span>
                        @else
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Unpaid</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('invoices.show', $invoice) }}" class="btn btn-outline-primary rounded-start-3" title="View Ledger"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('invoices.pdf', [$invoice, 'download' => 1]) }}" class="btn btn-outline-secondary" title="Download PDF" target="_blank"><i class="bi bi-file-pdf"></i></a>
                            <form action="{{ route('invoices.destroy', $invoice) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this invoice?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger rounded-end-3" title="Delete Invoice">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted fs-7">No invoices generated yet matching filters.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($invoices->hasPages())
    <div class="card-footer bg-transparent border-0 py-3">
        {{ $invoices->links() }}
    </div>
    @endif
</div>
@endsection
