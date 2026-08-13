@extends('layouts.app')

@section('title', 'Invoice #' . $invoice->invoice_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Invoices</a></li>
                <li class="breadcrumb-item active">#{{ $invoice->invoice_number }}</li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0 d-flex align-items-center gap-2">
            Invoice #{{ $invoice->invoice_number }}
            @if($invoice->status === 'paid')
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-6 fw-normal">Paid</span>
            @elseif($invoice->status === 'partially_paid')
                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill fs-6 fw-normal">Partially Paid</span>
            @elseif($invoice->status === 'overdue')
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill fs-6 fw-normal">Overdue</span>
            @else
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill fs-6 fw-normal">Unpaid</span>
            @endif
        </h3>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('invoices.pdf', [$invoice, 'download' => 1]) }}" class="btn btn-outline-primary shadow-sm" target="_blank">
            <i class="bi bi-file-pdf-fill me-1"></i> Download PDF
        </a>
        @if($invoice->status !== 'paid')
        <button type="button" class="btn btn-emm-primary shadow-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
            <i class="bi bi-credit-card-fill me-1"></i> Record Payment
        </button>
        @endif
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Client Info -->
    <div class="col-md-4">
        <div class="card card-dashboard h-100">
            <div class="card-body">
                <span class="text-secondary small fw-semibold">Billed To</span>
                @if($invoice->client)
                    <h5 class="fw-bold mt-2 mb-1">
                        <a href="{{ route('clients.show', $invoice->client) }}" class="text-decoration-none" style="color: var(--emm-navy-deep);">
                            {{ $invoice->client->name }}
                        </a>
                    </h5>
                    @if($invoice->client->company_name)
                        <p class="text-muted small mb-1">{{ $invoice->client->company_name }}</p>
                    @endif
                    <div class="extra-small text-secondary">{{ $invoice->client->email }}</div>
                @else
                    <p class="text-muted mb-0">Client unavailable</p>
                @endif
            </div>
        </div>
    </div>

    <!-- Invoice Summary -->
    <div class="col-md-4">
        <div class="card card-dashboard h-100">
            <div class="card-body">
                <span class="text-secondary small fw-semibold">Payment Terms</span>
                <div class="mt-2">
                    <div class="small">Due Date: <strong>{{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'N/A' }}</strong></div>
                    <div class="small mt-1">Generated: <strong>{{ $invoice->created_at ? $invoice->created_at->format('M d, Y') : 'N/A' }}</strong></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Balance Ledger -->
    <div class="col-md-4">
        <div class="card card-dashboard h-100">
            <div class="card-body">
                <span class="text-secondary small fw-semibold">Balance Ledger</span>
                <div class="d-flex justify-content-between align-items-center mt-2">
                    <span class="small">Total Amount:</span>
                    <span class="fw-bold">BDT {{ number_format($invoice->total_amount, 2) }}</span>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small">Paid Amount:</span>
                    <span class="fw-bold text-success">BDT {{ number_format($invoice->paid_amount, 2) }}</span>
                </div>
                <hr class="my-2">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="fw-bold">Remaining Balance:</span>
                    <span class="fw-bold fs-5 {{ ($invoice->total_amount - $invoice->paid_amount) > 0 ? 'text-danger' : 'text-success' }}">
                        BDT {{ number_format(max(0, $invoice->total_amount - $invoice->paid_amount), 2) }}
                    </span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Itemized Table -->
<div class="card card-dashboard mb-4 overflow-hidden">
    <div class="card-header bg-transparent py-3">
        <h5 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Locked Line Items</h5>
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Description</th>
                    <th>Linked Service</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($invoice->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td class="fw-semibold">{{ $item->description }}</td>
                    <td>
                        @if($item->order)
                            <a href="{{ route('orders.show', $item->order) }}" class="badge bg-secondary-subtle text-secondary text-decoration-none">
                                {{ $item->order->service_name }}
                            </a>
                        @else
                            <span class="text-muted small">&mdash;</span>
                        @endif
                    </td>
                    <td class="text-end fw-bold">BDT {{ number_format($item->amount, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<!-- Partial Payments History Ledger -->
<div class="card card-dashboard mb-4 overflow-hidden">
    <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold mb-0"><i class="bi bi-receipt me-2 text-primary"></i>Payment History Ledger</h5>
        @if($invoice->status !== 'paid')
        <button type="button" class="btn btn-outline-success btn-sm" data-bs-toggle="modal" data-bs-target="#recordPaymentModal">
            <i class="bi bi-plus-lg me-1"></i> Add Payment
        </button>
        @endif
    </div>
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>Payment Date</th>
                    <th>Target Service(s)</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th>Amount Paid</th>
                    <th>Recorded By</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invoice->payments as $payment)
                <tr>
                    <td>{{ $payment->payment_date ? $payment->payment_date->format('M d, Y H:i') : 'N/A' }}</td>
                    <td>
                        @foreach($invoice->items as $item)
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1">
                                <i class="bi bi-box-seam me-1"></i>{{ $item->order->service_name ?? $item->description }}
                            </span>
                        @endforeach
                    </td>
                    <td><span class="badge bg-light text-dark border text-uppercase">{{ str_replace('_', ' ', $payment->payment_method) }}</span></td>
                    <td><code>{{ $payment->transaction_reference ?? 'N/A' }}</code></td>
                    <td class="fw-bold text-success">BDT {{ number_format($payment->amount_paid, 2) }}</td>
                    <td class="small text-muted">{{ $payment->createdByUser->name ?? 'System' }}</td>
                    <td class="text-end">
                        <form action="{{ route('payments.destroy', $payment) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to void this payment? This will revert invoice balances and linked service expiry dates.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger border-0 rounded-circle p-1.5" title="Void Payment">
                                <i class="bi bi-trash fs-6"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-3 text-muted fs-7">No payments recorded against this invoice yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- Record Payment Modal -->
@if($invoice->status !== 'paid')
<div class="modal fade" id="recordPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('invoices.payments.store', $invoice) }}" method="POST" id="recordPaymentForm">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-credit-card me-2 text-success"></i>Record Partial / Full Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="mb-3 p-3 rounded bg-light border">
                        <label class="form-label extra-small text-secondary fw-semibold mb-1">Target Service(s)</label>
                        <div>
                            @foreach($invoice->items as $item)
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle me-1 fs-7">
                                    <i class="bi bi-box-seam me-1"></i>{{ $item->order->service_name ?? $item->description }} (BDT {{ number_format($item->amount, 2) }})
                                </span>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Amount Paid (BDT) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount_paid" class="form-control" value="{{ old('amount_paid', max(0, $invoice->total_amount - $invoice->paid_amount)) }}" max="{{ max(0, $invoice->total_amount - $invoice->paid_amount) }}" required>
                        <div class="form-text fs-8">Remaining balance: BDT {{ number_format(max(0, $invoice->total_amount - $invoice->paid_amount), 2) }}</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Method <span class="text-danger">*</span></label>
                        <select name="payment_method" class="form-select" required>
                            <option value="bank_transfer">Bank Transfer</option>
                            <option value="credit_card">Credit Card</option>
                            <option value="cash">Cash</option>
                            <option value="cheque">Cheque</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Transaction Reference</label>
                        <input type="text" name="transaction_reference" class="form-control" placeholder="TXN-123456 / Check #">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Payment Date</label>
                        <input type="datetime-local" name="payment_date" class="form-control" value="{{ date('Y-m-d\TH:i') }}">
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-emm-primary btn-sm">Record Payment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Accidental Click Confirmation Modal -->
<div class="modal fade" id="confirmPaymentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-primary"><i class="bi bi-shield-check me-2"></i>Confirm Payment Record</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body pt-3">
                <p class="mb-0 fs-7" id="confirmModalText">Are you sure you want to record this payment?</p>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-emm-primary btn-sm" id="submitFinalPaymentBtn">Confirm & Record</button>
            </div>
        </div>
    </div>
</div>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const recordPaymentForm = document.getElementById('recordPaymentForm');
        const confirmPaymentModalEl = document.getElementById('confirmPaymentModal');
        const confirmModalText = document.getElementById('confirmModalText');
        const submitFinalPaymentBtn = document.getElementById('submitFinalPaymentBtn');

        if (recordPaymentForm && confirmPaymentModalEl) {
            const confirmPaymentModal = new bootstrap.Modal(confirmPaymentModalEl);

            recordPaymentForm.addEventListener('submit', (e) => {
                if (!recordPaymentForm.dataset.confirmed) {
                    e.preventDefault();

                    const amountInput = recordPaymentForm.querySelector('[name="amount_paid"]');
                    const methodSelect = recordPaymentForm.querySelector('[name="payment_method"]');

                    const amount = amountInput ? parseFloat(amountInput.value || '0').toFixed(2) : '0.00';
                    const method = methodSelect ? methodSelect.options[methodSelect.selectedIndex].text : 'Payment Method';
                    const clientName = "{{ addslashes($invoice->client->name ?? 'Client') }}";

                    confirmModalText.textContent = `Are you sure you want to record a payment of BDT ${amount} via ${method} for ${clientName}? This will update invoice balances and active service dates.`;

                    // Hide record modal & show confirm modal
                    const recordModalEl = document.getElementById('recordPaymentModal');
                    if (recordModalEl) {
                        const recordModal = bootstrap.Modal.getInstance(recordModalEl);
                        if (recordModal) recordModal.hide();
                    }

                    confirmPaymentModal.show();
                }
            });

            if (submitFinalPaymentBtn) {
                submitFinalPaymentBtn.addEventListener('click', () => {
                    recordPaymentForm.dataset.confirmed = 'true';
                    recordPaymentForm.submit();
                });
            }
        }
    });
</script>
@endpush
@endsection
