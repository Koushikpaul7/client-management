@extends('layouts.app')

@section('title', 'Create Order - Emm Clients Management System')

@section('content')
<div class="mb-4">
    <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1 small">
            <li class="breadcrumb-item"><a href="{{ route('orders.index') }}">Orders</a></li>
            <li class="breadcrumb-item active">Create Order</li>
        </ol>
    </nav>
    <h3 class="fw-bold mb-0">Create New Order & Assign Service</h3>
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

<form action="{{ route('orders.store') }}" method="POST">
    @csrf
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
                                <option value="{{ $client->id }}" {{ old('client_id', $selectedClientId) == $client->id ? 'selected' : '' }}>
                                    {{ $client->name }} {{ $client->company_name ? "({$client->company_name})" : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Service Name <span class="text-danger">*</span></label>
                        <input type="text" name="service_name" class="form-control" value="{{ old('service_name') }}" placeholder="e.g. Enterprise VPS Node #1" required>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Service Type <span class="text-danger">*</span></label>
                        <select name="service_type" class="form-select" required>
                            <option value="web_dev" {{ old('service_type') === 'web_dev' ? 'selected' : '' }}>Web Development</option>
                            <option value="shared_hosting" {{ old('service_type') === 'shared_hosting' ? 'selected' : '' }}>Shared Hosting</option>
                            <option value="vps" {{ old('service_type') === 'vps' ? 'selected' : '' }}>VPS Hosting</option>
                            <option value="domain" {{ old('service_type') === 'domain' ? 'selected' : '' }}>Domain Registration</option>
                            <option value="monthly_maintenance" {{ old('service_type') === 'monthly_maintenance' ? 'selected' : '' }}>Monthly Maintenance</option>
                            <option value="extra_feature" {{ old('service_type') === 'extra_feature' ? 'selected' : '' }}>Extra Feature / Addon</option>
                            <option value="custom" {{ old('service_type') === 'custom' ? 'selected' : '' }}>Custom Service</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Billing Cycle <span class="text-danger">*</span></label>
                        <select name="billing_cycle" class="form-select" id="billingCycleSelect" required>
                            <option value="one_time" {{ old('billing_cycle') === 'one_time' ? 'selected' : '' }}>One-Time Charge</option>
                            <option value="monthly" {{ old('billing_cycle', 'monthly') === 'monthly' ? 'selected' : '' }}>Monthly Recurring</option>
                            <option value="yearly" {{ old('billing_cycle') === 'yearly' ? 'selected' : '' }}>Yearly Recurring</option>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Amount ($) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" name="amount" class="form-control" value="{{ old('amount') }}" placeholder="99.99" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Purchase Date <span class="text-danger">*</span></label>
                        <input type="date" name="purchase_date" class="form-control" value="{{ old('purchase_date', date('Y-m-d')) }}" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" value="{{ old('expiry_date') }}">
                        <div class="form-text extra-small">Leave blank for no expiration (or one-time orders).</div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">Initial Status <span class="text-danger">*</span></label>
                        <select name="status" class="form-select" required>
                            <option value="active" {{ old('status', 'active') === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="expiring_soon" {{ old('status') === 'expiring_soon' ? 'selected' : '' }}>Expiring Soon</option>
                            <option value="expired" {{ old('status') === 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="suspended" {{ old('status') === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="cancelled" {{ old('status') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <!-- Dynamic Custom Fields Form Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-transparent py-3">
                    <h5 class="fw-bold mb-0"><i class="bi bi-sliders me-2 text-primary"></i>Custom Service Config</h5>
                </div>
                <div class="card-body">
                    @forelse($customFields as $field)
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
                                        <option value="{{ $opt }}" {{ old("custom_fields.{$field->id}") == $opt ? 'selected' : '' }}>{{ $opt }}</option>
                                    @endforeach
                                @endif
                            </select>
                        @elseif($field->field_type === 'number')
                            <input type="number" name="custom_fields[{{ $field->id }}]" class="form-control" value="{{ old("custom_fields.{$field->id}") }}" {{ $field->is_required ? 'required' : '' }}>
                        @elseif($field->field_type === 'date')
                            <input type="date" name="custom_fields[{{ $field->id }}]" class="form-control" value="{{ old("custom_fields.{$field->id}") }}" {{ $field->is_required ? 'required' : '' }}>
                        @elseif($field->field_type === 'encrypted_password')
                            <input type="password" name="custom_fields[{{ $field->id }}]" class="form-control" placeholder="Will be encrypted at rest" {{ $field->is_required ? 'required' : '' }}>
                        @else
                            <input type="text" name="custom_fields[{{ $field->id }}]" class="form-control" value="{{ old("custom_fields.{$field->id}") }}" {{ $field->is_required ? 'required' : '' }}>
                        @endif
                    </div>
                    @empty
                    <p class="text-muted small mb-0">No dynamic custom fields configured in system.</p>
                    @endforelse
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-3 fw-bold shadow-sm">
                <i class="bi bi-check-circle-fill me-2"></i> Save & Assign Order
            </button>
        </div>
    </div>
</form>
@endsection
