@extends('layouts.app')

@section('title', $client->name . ' - Client Profile')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="{{ route('clients.index') }}">Clients</a></li>
                <li class="breadcrumb-item active">{{ $client->name }}</li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0 d-flex align-items-center gap-2">
            {{ $client->name }}
            @if($client->status === 'active')
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-6 fw-normal">Active</span>
            @elseif($client->status === 'inactive')
                <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill fs-6 fw-normal">Inactive</span>
            @else
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill fs-6 fw-normal">Suspended</span>
            @endif
        </h3>
        @if($client->company_name)
            <p class="text-secondary mb-0 small"><i class="bi bi-building me-1"></i>{{ $client->company_name }}</p>
        @endif
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-outline-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#sendMailModal">
            <i class="bi bi-envelope-fill me-1"></i> Send Email
        </button>
        <a href="{{ route('orders.create', ['client_id' => $client->id]) }}" class="btn btn-primary shadow-sm">
            <i class="bi bi-box-seam-fill me-1"></i> Add Order for Client
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Unpaid Dues Card -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <span class="text-secondary small fw-semibold">Total Unpaid Dues</span>
                <h2 class="fw-bold {{ $totalUnpaidDues > 0 ? 'text-danger' : 'text-success' }} my-2">
                    ${{ number_format($totalUnpaidDues, 2) }}
                </h2>
                <p class="text-muted extra-small mb-0">
                    {{ $totalUnpaidDues > 0 ? 'Outstanding balance across invoices' : 'Account is fully paid up' }}
                </p>
            </div>
        </div>
    </div>

    <!-- Active Services Card -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <span class="text-secondary small fw-semibold">Active Services & Subscriptions</span>
                <h2 class="fw-bold text-primary my-2">
                    {{ $client->orders->where('status', 'active')->count() }} Active
                </h2>
                <p class="text-muted extra-small mb-0">
                    Total orders: {{ $client->orders->count() }} ({{ $client->orders->where('billing_cycle', '!=', 'one_time')->count() }} recurring)
                </p>
            </div>
        </div>
    </div>

    <!-- Contact Info Card -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <span class="text-secondary small fw-semibold">Contact & Billing Info</span>
                <div class="mt-2 small">
                    <div><i class="bi bi-envelope text-primary me-2"></i>{{ $client->email }}</div>
                    <div><i class="bi bi-telephone text-primary me-2"></i>{{ $client->phone ?? 'No phone provided' }}</div>
                    <div class="mt-1 text-muted"><i class="bi bi-geo-alt text-primary me-2"></i>{{ $client->billing_address ?? 'No address provided' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Orders & Services List -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>Orders & Assigned Services</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Service Name</th>
                    <th>Type</th>
                    <th>Billing Cycle</th>
                    <th>Amount</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($client->orders as $order)
                <tr>
                    <td>
                        <a href="{{ route('orders.show', $order) }}" class="fw-semibold text-decoration-none">
                            {{ $order->service_name }}
                        </a>
                    </td>
                    <td><span class="badge bg-secondary-subtle text-secondary text-uppercase">{{ str_replace('_', ' ', $order->service_type) }}</span></td>
                    <td><span class="badge bg-info-subtle text-info text-capitalize">{{ str_replace('_', ' ', $order->billing_cycle) }}</span></td>
                    <td class="fw-bold">${{ number_format($order->amount, 2) }}</td>
                    <td>
                        @if($order->expiry_date)
                            {{ $order->expiry_date->format('M d, Y') }}
                        @else
                            <span class="text-muted">&mdash;</span>
                        @endif
                    </td>
                    <td>
                        @if($order->status === 'active')
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Active</span>
                        @elseif($order->status === 'expiring_soon')
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle">Expiring Soon</span>
                        @elseif($order->status === 'expired')
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Expired</span>
                        @elseif($order->status === 'suspended')
                            <span class="badge bg-dark-subtle text-dark border border-dark-subtle">Suspended</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary">Cancelled</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('orders.show', $order) }}" class="btn btn-outline-primary" title="View Order"><i class="bi bi-eye"></i></a>
                            <a href="{{ route('orders.edit', $order) }}" class="btn btn-outline-secondary" title="Edit Order"><i class="bi bi-pencil"></i></a>
                            <form action="{{ route('orders.toggle-status', $order) }}" method="POST" class="d-inline">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="btn btn-outline-{{ $order->status === 'suspended' ? 'success' : 'warning' }}" title="Toggle Status">
                                    <i class="bi bi-power"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-secondary">No orders assigned to this client yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Payment History -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-receipt-cutoff me-2 text-primary"></i>Payment History</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Invoice #</th>
                    <th>Target Service(s)</th>
                    <th>Payment Date</th>
                    <th>Payment Method</th>
                    <th>Transaction Ref</th>
                    <th>Amount Paid</th>
                    <th>Recorded By</th>
                </tr>
            </thead>
            <tbody>
                @forelse($paymentHistory as $payment)
                <tr>
                    <td class="fw-semibold">#{{ $payment->invoice->invoice_number }}</td>
                    <td>
                        @foreach($payment->invoice->items as $item)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1">
                                <i class="bi bi-box-seam me-1"></i>{{ $item->order->service_name ?? $item->description }}
                            </span>
                        @endforeach
                    </td>
                    <td>{{ $payment->payment_date ? $payment->payment_date->format('M d, Y H:i') : 'N/A' }}</td>
                    <td><span class="badge bg-light text-dark border text-uppercase">{{ str_replace('_', ' ', $payment->payment_method) }}</span></td>
                    <td><code>{{ $payment->transaction_reference ?? 'N/A' }}</code></td>
                    <td class="fw-bold text-success">${{ number_format($payment->amount_paid, 2) }}</td>
                    <td class="small text-muted">{{ $payment->createdByUser->name ?? 'System' }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-3 text-secondary">No payment history records found for this client.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Mail Dispatch Logs Audit Trail -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0"><i class="bi bi-send-check me-2 text-primary"></i>Mail Dispatch Audit Logs</h5>
        <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sendMailModal">
            <i class="bi bi-paperplane-fill me-1"></i> Manual Dispatch
        </button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th>Dispatched At</th>
                    <th>Recipient</th>
                    <th>Subject</th>
                    <th>Mail Type</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse($client->mailLogs as $log)
                <tr>
                    <td class="small">{{ $log->dispatched_at ? $log->dispatched_at->format('M d, Y H:i') : 'N/A' }}</td>
                    <td>{{ $log->recipient_email }}</td>
                    <td class="fw-semibold">{{ $log->email_subject }}</td>
                    <td><span class="badge bg-secondary-subtle text-secondary text-uppercase">{{ str_replace('_', ' ', $log->mail_type) }}</span></td>
                    <td>
                        @if($log->status === 'sent')
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill">Sent</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill" title="{{ $log->error_message }}">Failed</span>
                        @endif
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="5" class="text-center py-3 text-secondary">No mail log entries for this client yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Send Email Modal -->
<div class="modal fade" id="sendMailModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('clients.send-mail', $client) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold"><i class="bi bi-envelope-paper me-2 text-primary"></i>Send Custom Email to {{ $client->name }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Recipient Email</label>
                        <input type="email" class="form-control" value="{{ $client->email }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email Subject <span class="text-danger">*</span></label>
                        <input type="text" name="email_subject" class="form-control" value="{{ old('email_subject') }}" placeholder="e.g. Server Maintenance Notice" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Message Body <span class="text-danger">*</span></label>
                        <textarea name="message_body" class="form-control" rows="5" placeholder="Write your message here..." required>{{ old('message_body') }}</textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary btn-sm">Dispatch Email</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
