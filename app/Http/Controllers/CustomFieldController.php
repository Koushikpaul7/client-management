<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomFieldRequest;
use App\Http\Requests\UpdateCustomFieldRequest;
use App\Models\CustomField;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CustomFieldController extends Controller
{
    /**
     * Display a listing of custom fields.
     */
    public function index(): View
    {
        $customFields = CustomField::latest()->paginate(15);

        return view('custom_fields.index', compact('customFields'));
    }

    /**
     * Store a newly created custom field.
     */
    public function store(StoreCustomFieldRequest $request): RedirectResponse
    {
        $fieldOptions = null;
        if ($request->filled('field_options')) {
            $rawOptions = array_map('trim', explode(',', $request->field_options));
            $fieldOptions = array_values(array_filter($rawOptions));
        }

        $customField = CustomField::create([
            'field_label' => $request->field_label,
            'field_type' => $request->field_type,
            'field_options' => $fieldOptions,
            'is_required' => $request->boolean('is_required'),
        ]);

        ActivityLogger::log('custom_field_created', 'CustomField', $customField->id, [
            'label' => $customField->field_label,
            'type' => $customField->field_type,
        ]);

        return redirect()->route('custom-fields.index')
            ->with('status', "Custom field '{$customField->field_label}' created successfully.");
    }

    /**
     * Update the specified custom field.
     */
    public function update(UpdateCustomFieldRequest $request, CustomField $customField): RedirectResponse
    {
        $fieldOptions = null;
        if ($request->filled('field_options')) {
            $rawOptions = array_map('trim', explode(',', $request->field_options));
            $fieldOptions = array_values(array_filter($rawOptions));
        }

        $customField->update([
            'field_label' => $request->field_label,
            'field_type' => $request->field_type,
            'field_options' => $fieldOptions,
            'is_required' => $request->boolean('is_required'),
        ]);

        ActivityLogger::log('custom_field_updated', 'CustomField', $customField->id, [
            'label' => $customField->field_label,
            'type' => $customField->field_type,
        ]);

        return redirect()->route('custom-fields.index')
            ->with('status', "Custom field '{$customField->field_label}' updated successfully.");
    }

    /**
     * Remove the specified custom field.
     */
    public function destroy(CustomField $customField): RedirectResponse
    {
        $label = $customField->field_label;
        $customField->delete();

        ActivityLogger::log('custom_field_deleted', 'CustomField', $customField->id, [
            'label' => $label,
        ]);

        return redirect()->route('custom-fields.index')
            ->with('status', "Custom field '{$label}' deleted successfully.");
    }
}
