@extends('layouts.app')

@section('title', 'Edit Order - ' . $order->service_name)

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Orders</a></li>
            <li class="breadcrumb-item"><a href="{{ route('orders.show', $order) }}">{{ $order->service_name }}</a></li>
            <li class="breadcrumb-item active">Edit</li>
        </ol>
    </nav>
    <h3 class="fw-bold mb-0">Edit Order #{{ $order->id }}</h3>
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

<form action="{{ route('orders.update', $order) }}" method="POST">
    @csrf
    @method('PUT')
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-box-seam me-2 text-primary"></i>Service & Billing Details</h5>
                </div>
                <div class="card-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Client <span class="text-danger">*</span></label>
                        <select name="client_id" class="form-select" required>
                            <option value="">Select Client...</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}" {{ old('client_id', $order->client_id) == $client->id ? 'selected' : '' }}>
                                    {{ $client->name }} {{ $client->company_name ? "({$client->company_name})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Service Name <span class="text-danger">*</span></label>
                        <input type="text" name="service_name" class="form-control" value="{{ old('service_name', $order->service_name) }}" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Service Type <span class="text-danger">*</span></label>
                        <select name="service_type" class="form-select" required>
                            <option value="web_dev" {{ old('service_type', $order->service_type) === 'web_dev' ? 'selected' : '' }}>Web Development</option>
                            <option value="shared_hosting" {{ old('service_type', $order->service_type) === 'shared_hosting' ? 'selected' : '' }}>Shared Hosting</option>
                            <option value="vps" {{ old('service_type', $order->service_type) === 'vps' ? 'selected' : '' }}>VPS Hosting</option>
                            <option value="domain" {{ old('service_type', $order->service_type) === 'domain' ? 'selected' : '' }}>Domain Registration</option>
                            <option value="monthly_maintenance" {{ old('service_type', $order->service_type) === 'monthly_maintenance' ? 'selected' : '' }}>Monthly Maintenance</option>
                            <option value="extra_feature" {{ old('service_type', $order->service_type) === 'extra_feature' ? 'selected' : '' }}>Extra Feature / Addon</option>
                            <option value="custom" {{ old('service_type', $order->service_type) === 'custom' ? 'selected' : '' }}>Custom Service</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Billing Cycle <span class="text-danger">*</span></label>
                        <select name="billing_cycle" class="form-select" required>
                            <option value="one_time" {{ old('billing_cycle', $order->billing_cycle) === 'one_time' ? 'selected' : '' }}>One-Time Charge</option>
                            <option value="monthly" {{ old('billing_cycle', $order->billing_cycle) === 'monthly' ? 'selected' : '' }}>Monthly Recurring</option>
                            <option value="yearly" {{ old('billing_cycle', $order->billing_cycle) === 'yearly' ? 'selected' : '' }}>Yearly Recurring</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Amount ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount', $order->amount) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', $order->purchase_date ? $order->purchase_date->format('Y-m-d') : '') }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date', $order->expiry_date ? $order->expiry_date->format('Y-m-d') : '') }}">
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ old('status', $order->status) === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="expiring_soon" {{ old('status', $order->status) === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                            <option value="expired" {{ old('status', $order->status) === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="suspended" {{ old('status', $order->status) === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="cancelled" {{ old('status', $order->status) === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-sliders me-2 text-primary"></i>Custom Service Config</h5>
                </div>
                <div class="card-body">
                    @forelse($customFields as $field)
                    @php
                        $val = $existingCustomValues[$field->id] ?? '';
                    @endphp
                    <div class="mb-3">
                        <label class="form-label">
                            {{ $field->field_label }}
                            @if($field->is_required)<span class="text-danger">*</span>@endif
                            @if($field->field_type === 'encrypted_password')
                                <i class="bi bi-shield-lock-fill text-warning ms-1" title="Encrypted credential"></i>
                            @endif
                        </label>

                        @if($field->field_type === 'select')
                            <select name="custom_fields[{{ $field->id }}]" class="form-select" {{ $field->is_required ? 'required' : '' }}>
                                <option value="">Select {{ $field->field_label }}...</option>
                                @if(is_array($field->field_options))
                                    @foreach($field->field_options as $opt)
                                        <option value="{{ $opt }}" {{ old("custom_fields.{$field->id}", $val) == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                @endif
                            </select>
                        @elseif($field->field_type === 'number')
                            <input type="number" name="custom_fields[{{ $field->id }}]" class="form-control" value="{{ old("custom_fields.{$field->id}", $val) }}" {{ $field->is_required ? 'required' : '' }}>
                        @elseif($field->field_type === 'date')
                            <input type="date" name="custom_fields[{{ $field->id }}]" class="form-control" value="{{ old("custom_fields.{$field->id}", $val) }}" {{ $field->is_required ? 'required' : '' }}>
                        @elseif($field->field_type === 'encrypted_password')
                            <input type="password" name="custom_fields[{{ $field->id }}]" class="form-control" placeholder="Leave blank to keep existing password" {{ $field->is_required && empty($val) ? 'required' : '' }}>
                        @else
                            <input type="text" name="custom_fields[{{ $field->id }}]" class="form-control" value="{{ old("custom_fields.{$field->id}", $val) }}" {{ $field->is_required ? 'required' : '' }}>
                        @endif
                    </div>
                    @empty
                    <p class="text-muted small mb-0">No dynamic custom fields configured in system.</p>
                    @endforelse
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold shadow-sm">
                <i class="bi bi-check-circle-fill me-2"></i> Update Order
            </button>
        </div>
    </div>
</form>
@endsection
