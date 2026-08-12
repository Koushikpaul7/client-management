<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_id' => ['required', 'exists:clients,id'],
            'service_name' => ['required', 'string', 'max:255'],
            'service_type' => ['required', 'string', Rule::in(['web_dev', 'shared_hosting', 'vps', 'domain', 'monthly_maintenance', 'extra_feature', 'custom'])],
            'purchase_date' => ['required', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:purchase_date'],
            'billing_cycle' => ['required', 'string', Rule::in(['one_time', 'monthly', 'yearly'])],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'string', Rule::in(['active', 'expiring_soon', 'expired', 'suspended', 'cancelled'])],
            'custom_fields' => ['nullable', 'array'],
        ];
    }
}
