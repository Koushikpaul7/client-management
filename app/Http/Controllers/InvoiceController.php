<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInvoiceRequest;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\ActivityLogger;
use App\Services\InvoiceService;
use App\Services\MailService;
use App\Services\PdfInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        protected InvoiceService $invoiceService,
        protected PdfInvoiceService $pdfInvoiceService,
        protected MailService $mailService
    ) {}

    /**
     * Display a listing of invoices.
     */
    public function index(Request $request): View
    {
        $query = Invoice::with(['client', 'payments'])->latest();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('client', function ($cq) use ($search) {
                        $cq->where('name', 'like', "%{$search}%")
                            ->orWhere('company_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('client_id')) {
            $query->where('client_id', $request->client_id);
        }

        $invoices = $query->paginate(15)->withQueryString();
        $clients = Client::orderBy('name')->get();

        return view('invoices.index', compact('invoices', 'clients'));
    }

    /**
     * Show the form for creating a new invoice.
     */
    public function create(Request $request): View
    {
        $clients = Client::orderBy('name')->get();
        $selectedClientId = $request->query('client_id');
        $selectedClientOrders = collect();

        if ($selectedClientId) {
            $selectedClientOrders = Order::where('client_id', $selectedClientId)->get();
        }

        return view('invoices.create', compact('clients', 'selectedClientId', 'selectedClientOrders'));
    }

    /**
     * Store a newly created invoice in storage.
     */
    public function store(StoreInvoiceRequest $request): RedirectResponse
    {
        $client = Client::findOrFail($request->client_id);

        $initialPayment = $request->filled('amount_paid') ? [
            'amount_paid' => (float) $request->amount_paid,
            'payment_method' => $request->payment_method ?? 'bank_transfer',
            'transaction_reference' => $request->transaction_reference,
            'payment_date' => $request->payment_date,
        ] : null;

        $invoice = $this->invoiceService->createInvoice(
            $client,
            $request->items,
            $request->due_date,
            $initialPayment
        );

        $this->mailService->sendInvoiceReceipt($invoice, $invoice->payments->first());

        ActivityLogger::log('invoice_created', 'Invoice', $invoice->id, [
            'invoice_number' => $invoice->invoice_number,
            'client_id' => $invoice->client_id,
            'total_amount' => $invoice->total_amount,
            'initial_paid_amount' => $request->amount_paid ?? 0.00,
        ]);

        return redirect()->route('invoices.show', $invoice)
            ->with('status', "Invoice '{$invoice->invoice_number}' generated successfully.");
    }

    /**
     * Display the specified invoice with payment ledger.
     */
    public function show(Invoice $invoice): View
    {
        $invoice->load(['client', 'items.order', 'payments.createdByUser']);

        return view('invoices.show', compact('invoice'));
    }

    /**
     * Download or stream PDF for the specified invoice.
     */
    public function downloadPdf(Invoice $invoice, Request $request): Response
    {
        $download = $request->query('download', 0) == 1;

        return $this->pdfInvoiceService->generatePdfResponse($invoice, $download);
    }

    /**
     * Remove the specified invoice from storage (soft delete).
     */
    public function destroy(Invoice $invoice): RedirectResponse
    {
        $number = $invoice->invoice_number;
        $invoice->delete();

        ActivityLogger::log('invoice_deleted', 'Invoice', $invoice->id, [
            'invoice_number' => $number,
        ]);

        return redirect()->route('invoices.index')
            ->with('status', "Invoice '{$number}' deleted successfully.");
    }
}
