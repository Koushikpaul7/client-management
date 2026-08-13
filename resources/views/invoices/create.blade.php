@extends('layouts.app')

@section('title', 'Generate Invoice - Emm Clients Management System')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item"><a href="{{ route('invoices.index') }}">Invoices</a></li>
            <li class="breadcrumb-item active">Generate Invoice</li>
        </ol>
    </nav>
    <h3 class="fw-bold mb-0">Generate Consolidated Multi-Service Invoice</h3>
</div>

@if ($errors->any())
    <div class="alert alert-danger alert-dismissible fade show shadow-sm mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-1"></i>
        <strong>Validation Errors:</strong>
        <ul class="mb-0 ps-3">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
@endif

<form action="{{ route('invoices.store') }}" method="POST" id="invoiceForm">
    @csrf
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-person me-2 text-primary"></i>Client & Payment Terms</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Client <span class="text-danger">*</span></label>
                        <select name="client_id" class="form-select" id="clientSelect" required>
                            <option value="">Select Client...</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}" {{ old('client_id', $selectedClientId) == $client->id ? 'selected' : '' }}>
                                    {{ $client->name }} {{ $client->company_name ? "({$client->company_name})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Due Date <span class="text-danger">*</span></label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date', date('Y-m-d', strtotime('+14 days'))) }}" required>
                    </div>
                </div>
            </div>

            <!-- Optional Initial Payment Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-wallet2 me-2 text-success"></i>Record Initial Payment (Optional)</h5>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Initial Paid Amount ($)</label>
                        <input type="number" step="0.01" min="0" name="amount_paid" class="form-control" value="{{ old('amount_paid') }}" placeholder="e.g. 200.00">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Payment Method</label>
                        <select name="payment_method" class="form-select">
                            <option value="bank_transfer" {{ old('payment_method') === 'bank_transfer' ? 'selected' : '' }}>Bank Transfer</option>
                            <option value="credit_card" {{ old('payment_method') === 'credit_card' ? 'selected' : '' }}>Credit Card</option>
                            <option value="cash" {{ old('payment_method') === 'cash' ? 'selected' : '' }}>Cash</option>
                            <option value="bkash" {{ old('payment_method') === 'bkash' ? 'selected' : '' }}>bKash</option>
                            <option value="nagad" {{ old('payment_method') === 'nagad' ? 'selected' : '' }}>Nagad</option>
                            <option value="paypal" {{ old('payment_method') === 'paypal' ? 'selected' : '' }}>PayPal</option>
                            <option value="custom" {{ old('payment_method') === 'custom' ? 'selected' : '' }}>Other / Custom</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Transaction Reference</label>
                        <input type="text" name="transaction_reference" class="form-control" value="{{ old('transaction_reference') }}" placeholder="e.g. TRX-998811">
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="{{ old('payment_date', date('Y-m-d')) }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0"><i class="bi bi-list-check me-2 text-primary"></i>Itemized Line Items</h5>
                    <button type="button" class="btn btn-outline-primary btn-sm" id="addItemBtn">
                        <i class="bi bi-plus-lg me-1"></i> Add Line Item
                    </button>
                </div>
                <div class="card-body">
                    <div id="itemsContainer">
                        @if(old('items'))
                            @foreach(old('items') as $idx => $oldItem)
                            <div class="row g-2 align-items-center mb-3 item-row">
                                <div class="col-md-5">
                                    <input type="text" name="items[{{ $idx }}][description]" class="form-control" placeholder="Description (e.g. Monthly VPS Retainer)" value="{{ $oldItem['description'] ?? '' }}" required>
                                </div>
                                <div class="col-md-4">
                                    <select name="items[{{ $idx }}][order_id]" class="form-select">
                                        <option value="">Link to Service (Optional)</option>
                                        @foreach($selectedClientOrders as $order)
                                            <option value="{{ $order->id }}" {{ ($oldItem['order_id'] ?? '') == $order->id ? 'selected' : '' }}>{{ $order->service_name }} (${{ $order->amount }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" step="0.01" name="items[{{ $idx }}][amount]" class="form-control item-amount" placeholder="Amount" value="{{ $oldItem['amount'] ?? '' }}" required>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-item-btn"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                            @endforeach
                        @else
                            <div class="row g-2 align-items-center mb-3 item-row">
                                <div class="col-md-5">
                                    <input type="text" name="items[0][description]" class="form-control" placeholder="Description (e.g. Monthly VPS Retainer)" required>
                                </div>
                                <div class="col-md-4">
                                    <select name="items[0][order_id]" class="form-select">
                                        <option value="">Link to Service (Optional)</option>
                                        @foreach($selectedClientOrders as $order)
                                            <option value="{{ $order->id }}">{{ $order->service_name }} (${{ $order->amount }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <input type="number" step="0.01" name="items[0][amount]" class="form-control item-amount" placeholder="Amount" required>
                                </div>
                                <div class="col-md-1 text-end">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-item-btn"><i class="bi bi-trash"></i></button>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold shadow-sm">
                <i class="bi bi-check-circle-fill me-2"></i> Issue Consolidated Invoice
            </button>
        </div>
    </div>
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        let itemIndex = document.querySelectorAll('.item-row').length;
        const container = document.getElementById('itemsContainer');
        const addItemBtn = document.getElementById('addItemBtn');

        addItemBtn.addEventListener('click', () => {
            const row = document.createElement('div');
            row.className = 'row g-2 align-items-center mb-3 item-row';
            row.innerHTML = `
                <div class="col-md-5">
                    <input type="text" name="items[${itemIndex}][description]" class="form-control" placeholder="Description (e.g. Custom Feature Dev)" required>
                </div>
                <div class="col-md-4">
                    <select name="items[${itemIndex}][order_id]" class="form-select">
                        <option value="">Link to Service (Optional)</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="number" step="0.01" name="items[${itemIndex}][amount]" class="form-control item-amount" placeholder="Amount" required>
                </div>
                <div class="col-md-1 text-end">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-item-btn"><i class="bi bi-trash"></i></button>
                </div>
            `;
            container.appendChild(row);
            itemIndex++;
        });

        container.addEventListener('click', (e) => {
            if (e.target.closest('.remove-item-btn')) {
                const rows = container.querySelectorAll('.item-row');
                if (rows.length > 1) {
                    e.target.closest('.item-row').remove();
                } else {
                    alert('An invoice must have at least one line item.');
                }
            }
        });
    });
</script>
@endpush
@endsection
