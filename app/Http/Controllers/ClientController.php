<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClientRequest;
use App\Http\Requests\UpdateClientRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Payment;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ClientController extends Controller
{
    /**
     * Display a listing of clients.
     */
    public function index(Request $request): View
    {
        $query = Client::latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('company_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $clients = $query->paginate(15)->withQueryString();

        return view('clients.index', compact('clients'));
    }

    /**
     * Store a newly created client.
     */
    public function store(StoreClientRequest $request): RedirectResponse
    {
        $client = Client::create($request->validated());

        ActivityLogger::log('client_created', 'Client', $client->id, [
            'name' => $client->name,
            'email' => $client->email,
        ]);

        return redirect()->route('clients.show', $client)
            ->with('status', "Client '{$client->name}' created successfully.");
    }

    /**
     * Display the client profile view.
     */
    public function show(Client $client): View
    {
        $client->load(['orders', 'invoices.items', 'invoices.payments', 'mailLogs']);

        // Calculate total unpaid dues
        $unpaidInvoices = Invoice::where('client_id', $client->id)
            ->whereIn('status', ['unpaid', 'partially_paid', 'overdue'])
            ->get();

        $totalUnpaidDues = $unpaidInvoices->sum(fn ($inv) => $inv->total_amount - $inv->paid_amount);

        // Fetch payment history for client invoices
        $invoiceIds = $client->invoices->pluck('id');
        $paymentHistory = Payment::whereIn('invoice_id', $invoiceIds)
            ->with(['invoice', 'createdByUser'])
            ->latest('payment_date')
            ->get();

        return view('clients.show', compact('client', 'totalUnpaidDues', 'paymentHistory'));
    }

    /**
     * Update the specified client.
     */
    public function update(UpdateClientRequest $request, Client $client): RedirectResponse
    {
        $client->update($request->validated());

        ActivityLogger::log('client_updated', 'Client', $client->id, [
            'name' => $client->name,
            'email' => $client->email,
        ]);

        return redirect()->route('clients.show', $client)
            ->with('status', "Client '{$client->name}' updated successfully.");
    }

    /**
     * Remove the specified client (soft delete).
     */
    public function destroy(Client $client): RedirectResponse
    {
        $name = $client->name;
        $client->delete();

        ActivityLogger::log('client_deleted', 'Client', $client->id, [
            'name' => $name,
        ]);

        return redirect()->route('clients.index')
            ->with('status', "Client '{$name}' deleted successfully.");
    }
}
