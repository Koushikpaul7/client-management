<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePaymentRequest;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\MailService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected MailService $mailService
    ) {}

    /**
     * Record a new partial or full payment for an invoice.
     */
    public function store(StorePaymentRequest $request, Invoice $invoice): RedirectResponse
    {
        $payment = $this->paymentService->recordPayment(
            $invoice,
            (float) $request->amount_paid,
            $request->payment_method,
            $request->transaction_reference,
            $request->payment_date,
            session('user_id')
        );

        $this->mailService->sendInvoiceReceipt($invoice, $payment);

        return redirect()->route('invoices.show', $invoice)
            ->with('status', "Payment of BDT {$payment->amount_paid} recorded successfully. Invoice status updated to {$invoice->fresh()->status}.");
    }

    /**
     * Void a payment record, roll back balances and order expiry dates.
     */
    public function destroy(Payment $payment): RedirectResponse
    {
        $loggedUser = User::find(session('user_id'));
        if (! $loggedUser || ! in_array($loggedUser->role, ['super_admin', 'staff_admin'])) {
            abort(403, 'Unauthorized action.');
        }

        $invoice = $payment->invoice;
        $this->paymentService->voidPayment($payment, $loggedUser);

        return redirect()->route('invoices.show', $invoice)
            ->with('status', 'Payment voided successfully. Invoice balance and linked service expiry dates have been recalculated.');
    }
}
