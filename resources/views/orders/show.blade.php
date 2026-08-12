@extends('layouts.app')

@section('title', 'Order Details - ' . $order->service_name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-1 small">
                <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Orders</a></li>
                <li class="breadcrumb-item active">{{ $order->service_name }}</li>
            </ol>
        </nav>
        <h3 class="fw-bold mb-0 d-flex align-items-center gap-2">
            {{ $order->service_name }}
            @if($order->status === 'active')
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill fs-6 fw-normal">Active</span>
            @elseif($order->status === 'expiring_soon')
                <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill fs-6 fw-normal">Expiring Soon</span>
            @elseif($order->status === 'expired')
                <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill fs-6 fw-normal">Expired</span>
            @elseif($order->status === 'suspended')
                <span class="badge bg-dark-subtle text-dark border border-dark-subtle rounded-pill fs-6 fw-normal">Suspended</span>
            @else
                <span class="badge bg-secondary-subtle text-secondary rounded-pill fs-6 fw-normal">Cancelled</span>
            @endif
        </h3>
    </div>
    <div class="d-flex gap-2">
        <form action="{{ route('orders.toggle-status', $order) }}" method="POST" class="d-inline">
            @csrf
            @method('PATCH')
            <button type="submit" class="btn btn-{{ $order->status === 'suspended' ? 'success' : 'warning' }} shadow-sm">
                <i class="bi bi-power me-1"></i> {{ $order->status === 'suspended' ? 'Reactivate Service' : 'Suspend Service' }}
            </button>
        </form>
        <a href="{{ route('orders.edit', $order) }}" class="btn btn-outline-secondary shadow-sm">
            <i class="bi bi-pencil-fill me-1"></i> Edit Order
        </a>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent py-3">
                <h5 class="fw-bold mb-0"><i class="bi bi-info-circle me-2 text-primary"></i>Order Overview</h5>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6">
                        <span class="text-muted small">Assigned Client</span>
                        <div class="fw-bold fs-6">
                            @if($order->client)
                                <a href="{{ route('clients.show', $order->client) }}" class="text-decoration-none">
                                    {{ $order->client->name }}
                                </a>
                            @else
                                <span class="text-muted">Unassigned</span>
                            @endif
                        </div>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted small">Service Type</span>
                        <div><span class="badge bg-secondary-subtle text-secondary text-uppercase">{{ str_replace('_', ' ', $order->service_type) }}</span></div>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted small">Billing Cycle</span>
                        <div><span class="badge bg-info-subtle text-info text-capitalize">{{ str_replace('_', ' ', $order->billing_cycle) }}</span></div>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted small">Amount</span>
                        <div class="fw-bold fs-5 text-primary">${{ number_format($order->amount, 2) }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted small">Purchase Date</span>
                        <div class="fw-semibold">{{ $order->purchase_date ? $order->purchase_date->format('M d, Y') : 'N/A' }}</div>
                    </div>
                    <div class="col-sm-6">
                        <span class="text-muted small">Expiry Date</span>
                        <div class="fw-semibold">
                            @if($order->expiry_date)
                                {{ $order->expiry_date->format('M d, Y') }}
                            @else
                                <span class="text-muted">&mdash; (No Expiration)</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-transparent py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bi bi-shield-lock me-2 text-primary"></i>Custom Service Config</h5>
            </div>
            <div class="card-body">
                @forelse($order->customValues as $cv)
                <div class="mb-3 pb-3 border-bottom last-border-0">
                    <span class="text-muted small d-block mb-1">{{ $cv->customField->field_label ?? 'Custom Field' }}</span>
                    @if($cv->customField && $cv->customField->field_type === 'encrypted_password')
                        <div class="d-flex align-items-center gap-2">
                            <span class="font-monospace text-warning fw-bold" id="cvVal{{ $cv->id }}">••••••••••••</span>
                            <button type="button" class="btn btn-outline-warning btn-sm py-0 px-2" onclick="revealCredential({{ $cv->id }})">
                                <i class="bi bi-eye-fill me-1"></i> Reveal
                            </button>
                        </div>
                    @else
                        <div class="fw-semibold text-break">{{ $cv->value ?? '&mdash;' }}</div>
                    @endif
                </div>
                @empty
                <p class="text-muted small mb-0">No dynamic custom values attached to this order.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function revealCredential(cvId) {
        const targetEl = document.getElementById('cvVal' + cvId);
        if (!targetEl) return;

        fetch(`/order-custom-values/${cvId}/decrypt`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(data => {
            if (data.value) {
                targetEl.textContent = data.value;
                targetEl.classList.remove('text-warning');
                targetEl.classList.add('text-success');
            }
        })
        .catch(err => console.error('Error revealing credential:', err));
    }
</script>
@endpush
@endsection
