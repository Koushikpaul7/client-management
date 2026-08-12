@extends('layouts.app')

@section('title', 'Custom Dynamic Fields - Emm Clients Management System')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h3 class="fw-extrabold mb-1 tracking-tight">Dynamic Custom Fields Engine</h3>
        <p class="text-muted mb-0 fs-7">Define custom inputs (Server IP, Root Password, cPanel Port, SSL Type, License Keys) for services.</p>
    </div>
    <button type="button" class="btn btn-brand shadow-sm" data-bs-toggle="modal" data-bs-target="#createFieldModal">
        <i class="bi bi-plus-lg me-1.5"></i> Add Custom Field
    </button>
</div>

<!-- Data Grid -->
<div class="card card-dashboard overflow-hidden">
    <div class="table-responsive">
        <table class="table table-custom align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Field Label</th>
                    <th>Field Type</th>
                    <th>Select Options</th>
                    <th>Required?</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customFields as $field)
                <tr>
                    <td class="fw-bold">#{{ $field->id }}</td>
                    <td class="fw-bold" style="color: var(--brand-primary);">{{ $field->field_label }}</td>
                    <td>
                        @if($field->field_type === 'encrypted_password')
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">
                                <i class="bi bi-lock-fill me-1"></i> Encrypted Credential
                            </span>
                        @elseif($field->field_type === 'select')
                            <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Select Dropdown</span>
                        @elseif($field->field_type === 'date')
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Date Picker</span>
                        @elseif($field->field_type === 'number')
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-3 py-1 fs-8 fw-semibold">Numeric</span>
                        @else
                            <span class="badge bg-body-tertiary text-body border rounded-pill px-3 py-1 fs-8 fw-semibold">Text Input</span>
                        @endif
                    </td>
                    <td class="fs-7">
                        @if($field->field_type === 'select' && !empty($field->field_options))
                            <span class="text-muted">{{ implode(', ', $field->field_options) }}</span>
                        @else
                            <span class="text-muted">&mdash;</span>
                        @endif
                    </td>
                    <td>
                        @if($field->is_required)
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2.5 py-1 fs-8 fw-semibold">Yes</span>
                        @else
                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2.5 py-1 fs-8 fw-semibold">No</span>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="btn-group btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary rounded-start-3" data-bs-toggle="modal" data-bs-target="#editFieldModal{{ $field->id }}">
                                <i class="bi bi-pencil me-1"></i> Edit
                            </button>
                            <form action="{{ route('custom-fields.destroy', $field) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this custom field?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger rounded-end-3">
                                    <i class="bi bi-trash"></i> Delete
                                </button>
                            </form>
                        </div>

                        <!-- Edit Field Modal -->
                        <div class="modal fade text-start" id="editFieldModal{{ $field->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <div class="modal-content">
                                    <form action="{{ route('custom-fields.update', $field) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header border-0 pb-0">
                                            <h5 class="modal-title fw-bold"><i class="bi bi-sliders me-2 text-primary"></i>Edit Custom Field #{{ $field->id }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body pt-3">
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Field Label</label>
                                                <input type="text" name="field_label" class="form-control" value="{{ old('field_label', $field->field_label) }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Field Type</label>
                                                <select name="field_type" class="form-select" required>
                                                    <option value="text" {{ old('field_type', $field->field_type) === 'text' ? 'selected' : '' }}>Text Input</option>
                                                    <option value="number" {{ old('field_type', $field->field_type) === 'number' ? 'selected' : '' }}>Number Input</option>
                                                    <option value="select" {{ old('field_type', $field->field_type) === 'select' ? 'selected' : '' }}>Select Dropdown</option>
                                                    <option value="date" {{ old('field_type', $field->field_type) === 'date' ? 'selected' : '' }}>Date Picker</option>
                                                    <option value="encrypted_password" {{ old('field_type', $field->field_type) === 'encrypted_password' ? 'selected' : '' }}>Encrypted Credential / Password</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label small fw-semibold">Options (Comma separated, for Select type)</label>
                                                <input type="text" name="field_options" class="form-control" value="{{ old('field_options', is_array($field->field_options) ? implode(', ', $field->field_options) : '') }}" placeholder="Option 1, Option 2, Option 3">
                                            </div>
                                            <div class="form-check mb-3">
                                                <input type="checkbox" name="is_required" value="1" class="form-check-input" id="editRequired{{ $field->id }}" {{ old('is_required', $field->is_required) ? 'checked' : '' }}>
                                                <label class="form-check-label small" for="editRequired{{ $field->id }}">Required field when creating order</label>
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
                    <td colspan="6" class="text-center py-4 text-muted fs-7">No custom dynamic fields created yet.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($customFields->hasPages())
    <div class="card-footer bg-transparent border-0 py-3">
        {{ $customFields->links() }}
    </div>
    @endif
</div>

<!-- Create Field Modal -->
<div class="modal fade" id="createFieldModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form action="{{ route('custom-fields.store') }}" method="POST">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle me-2 text-primary"></i>Create Dynamic Custom Field</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body pt-3">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Field Label</label>
                        <input type="text" name="field_label" class="form-control" value="{{ old('field_label') }}" placeholder="e.g. Server IP, Root Password, cPanel Port" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Field Type</label>
                        <select name="field_type" class="form-select" required>
                            <option value="text" {{ old('field_type') === 'text' ? 'selected' : '' }}>Text Input</option>
                            <option value="number" {{ old('field_type') === 'number' ? 'selected' : '' }}>Number Input</option>
                            <option value="select" {{ old('field_type') === 'select' ? 'selected' : '' }}>Select Dropdown</option>
                            <option value="date" {{ old('field_type') === 'date' ? 'selected' : '' }}>Date Picker</option>
                            <option value="encrypted_password" {{ old('field_type') === 'encrypted_password' ? 'selected' : '' }}>Encrypted Credential / Password</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Options (Comma separated, for Select type)</label>
                        <input type="text" name="field_options" class="form-control" value="{{ old('field_options') }}" placeholder="Let's Encrypt, Cloudflare, Custom SSL">
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="is_required" value="1" class="form-check-input" id="createRequired" {{ old('is_required') ? 'checked' : '' }}>
                        <label class="form-check-label small" for="createRequired">Required field when creating order</label>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand btn-sm">Create Field</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
