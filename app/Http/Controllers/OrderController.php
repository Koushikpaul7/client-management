<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreOrderRequest;
use App\Http\Requests\UpdateOrderRequest;
use App\Models\Client;
use App\Models\CustomField;
use App\Models\Order;
use App\Models\OrderCustomValue;
use App\Services\ActivityLogger;
use App\Services\MailService;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        protected OrderService $orderService,
        protected MailService $mailService
    ) {}

    /**
     * Display a listing of orders.
     */
    public function index(Request $request): View
    {
        $this->orderService->recalculateAllOrders();

        $query = Order::with('client')->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('service_name', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('service_type')) {
            $query->where('service_type', $request->service_type);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        $orders = $query->paginate(15)->withQueryString();
        $clients = Client::orderBy('name')->get();

        return view('orders.index', compact('orders', 'clients'));
    }

    /**
     * Show the form for creating a new order.
     */
    public function create(Request $request): View
    {
        $clients = Client::orderBy('name')->get();
        $customFields = CustomField::all();
        $selectedClientId = $request->query('client_id');

        return view('orders.create', compact('clients', 'customFields', 'selectedClientId'));
    }

    /**
     * Store a newly created order in storage.
     */
    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $order = Order::create($request->validated());
        $this->orderService->recalculateStatus($order);

        if ($request->has('custom_fields') && is_array($request->custom_fields)) {
            $this->orderService->saveCustomValues($order, $request->custom_fields);
        }

        $this->mailService->sendOrderConfirmation($order);

        ActivityLogger::log('order_created', 'Order', $order->id, [
            'service_name' => $order->service_name,
            'client_id' => $order->client_id,
            'amount' => $order->amount,
        ]);

        return redirect()->route('orders.show', $order)
            ->with('status', "Order '{$order->service_name}' created successfully.");
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order): View
    {
        $this->orderService->recalculateStatus($order);
        $order->load(['client', 'customValues.customField', 'invoiceItems.invoice']);

        return view('orders.show', compact('order'));
    }

    /**
     * Show the form for editing the specified order.
     */
    public function edit(Order $order): View
    {
        $clients = Client::orderBy('name')->get();
        $customFields = CustomField::all();
        $order->load('customValues');

        $existingCustomValues = $order->customValues->pluck('value', 'custom_field_id')->toArray();

        return view('orders.edit', compact('order', 'clients', 'customFields', 'existingCustomValues'));
    }

    /**
     * Update the specified order in storage.
     */
    public function update(UpdateOrderRequest $request, Order $order): RedirectResponse
    {
        $order->update($request->validated());
        $this->orderService->recalculateStatus($order);

        if ($request->has('custom_fields') && is_array($request->custom_fields)) {
            $this->orderService->saveCustomValues($order, $request->custom_fields);
        }

        ActivityLogger::log('order_updated', 'Order', $order->id, [
            'service_name' => $order->service_name,
            'status' => $order->status,
        ]);

        return redirect()->route('orders.show', $order)
            ->with('status', "Order '{$order->service_name}' updated successfully.");
    }

    /**
     * Manually toggle an order's status between active and suspended.
     */
    public function toggleStatus(Order $order): RedirectResponse
    {
        $oldStatus = $order->status;
        $order = $this->orderService->toggleStatus($order);

        ActivityLogger::log('order_status_toggled', 'Order', $order->id, [
            'old_status' => $oldStatus,
            'new_status' => $order->status,
        ]);

        return redirect()->back()
            ->with('status', "Order '{$order->service_name}' status changed to {$order->status}.");
    }

    /**
     * Remove the specified order from storage (soft delete).
     */
    public function destroy(Order $order): RedirectResponse
    {
        $serviceName = $order->service_name;
        $order->delete();

        ActivityLogger::log('order_deleted', 'Order', $order->id, [
            'service_name' => $serviceName,
        ]);

        return redirect()->route('orders.index')
            ->with('status', "Order '{$serviceName}' deleted successfully.");
    }

    /**
     * Decrypt and return an encrypted credential custom value.
     */
    public function decryptCustomValue(OrderCustomValue $customValue): JsonResponse
    {
        $value = $customValue->value;

        try {
            if ($value && (str_starts_with($value, 'eyJ') || str_starts_with($value, 'eyJpdi'))) {
                $value = Crypt::decryptString($value);
            }
        } catch (\Throwable $e) {
            // value already decrypted by Eloquent cast
        }

        return response()->json([
            'id' => $customValue->id,
            'label' => $customValue->customField?->field_label,
            'value' => $value,
        ]);
    }
}
