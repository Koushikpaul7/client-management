<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(protected OrderService $orderService) {}

    /**
     * Record a payment against an invoice inside a database transaction,
     * update the balance ledger, and trigger order auto-renewals when fully paid.
     */
    public function recordPayment(
        Invoice $invoice,
        float $amountPaid,
        string $paymentMethod,
        ?string $transactionRef = null,
        ?string $paymentDate = null,
        ?int $userId = null
    ): Payment {
        return DB::transaction(function () use ($invoice, $amountPaid, $paymentMethod, $transactionRef, $paymentDate, $userId) {
            $creatorId = $userId ?? session('user_id') ?? User::first()?->id;

            $payment = Payment::create([
                'invoice_id' => $invoice->id,
                'amount_paid' => $amountPaid,
                'payment_method' => $paymentMethod,
                'transaction_reference' => $transactionRef,
                'payment_date' => $paymentDate ?? now(),
                'created_by_user_id' => $creatorId,
            ]);

            $newPaidTotal = (float) $invoice->payments()->sum('amount_paid');
            $invoice->paid_amount = $newPaidTotal;

            if ($newPaidTotal >= (float) $invoice->total_amount) {
                $invoice->status = 'paid';
            } elseif ($newPaidTotal > 0) {
                $invoice->status = 'partially_paid';
            } else {
                $invoice->status = Carbon::parse($invoice->due_date)->isPast() ? 'overdue' : 'unpaid';
            }

            $invoice->save();

            // AUTO-RENEWAL TRIGGER: If invoice becomes fully paid, renew linked recurring orders
            if ($invoice->status === 'paid') {
                $invoice->load('items.order');
                foreach ($invoice->items as $item) {
                    if ($item->order && $item->order->billing_cycle !== 'one_time') {
                        $this->orderService->renewOrder($item->order);
                    }
                }
            }

            ActivityLogger::log('payment_recorded', 'Payment', $payment->id, [
                'invoice_number' => $invoice->invoice_number,
                'amount_paid' => $amountPaid,
                'new_invoice_status' => $invoice->status,
            ]);

            return $payment;
        });
    }

    /**
     * Void/revert a recorded payment inside a database transaction,
     * recalculate invoice balances and statuses, revert order renewals if applicable,
     * and write audit log.
     */
    public function voidPayment(Payment $payment, ?User $adminUser = null): void
    {
        DB::transaction(function () use ($payment, $adminUser) {
            $invoice = $payment->invoice;
            $previousInvoiceStatus = $invoice->status;
            $paymentAmount = (float) $payment->amount_paid;
            $paymentId = $payment->id;
            $invoiceId = $invoice->id;

            // Delete payment record
            $payment->delete();

            // Recalculate invoice paid amount
            $newPaidTotal = (float) $invoice->payments()->sum('amount_paid');
            $invoice->paid_amount = $newPaidTotal;

            if ($newPaidTotal >= (float) $invoice->total_amount) {
                $invoice->status = 'paid';
            } elseif ($newPaidTotal > 0) {
                $invoice->status = 'partially_paid';
            } else {
                $invoice->status = Carbon::parse($invoice->due_date)->isPast() ? 'overdue' : 'unpaid';
            }

            $invoice->save();

            // ROLLBACK ORDER LIFECYCLE: Revert order expiry date if invoice status dropped from paid to non-paid
            $revertedOrders = [];
            if ($previousInvoiceStatus === 'paid' && $invoice->status !== 'paid') {
                $invoice->load('items.order');
                foreach ($invoice->items as $item) {
                    if ($item->order && $item->order->billing_cycle !== 'one_time') {
                        $revertedOrder = $this->orderService->revertOrderRenewal($item->order);
                        $revertedOrders[] = [
                            'order_id' => $revertedOrder->id,
                            'service_name' => $revertedOrder->service_name,
                            'new_expiry_date' => $revertedOrder->expiry_date?->format('Y-m-d'),
                            'new_status' => $revertedOrder->status,
                        ];
                    }
                }
            }

            // Audit Logging via ActivityLogger
            ActivityLogger::log('void_payment', 'Payment', $paymentId, [
                'invoice_id' => $invoiceId,
                'invoice_number' => $invoice->invoice_number,
                'amount_reversed' => $paymentAmount,
                'previous_invoice_status' => $previousInvoiceStatus,
                'new_invoice_status' => $invoice->status,
                'reverted_expiry_dates' => $revertedOrders,
                'admin_user_id' => $adminUser?->id ?? session('user_id'),
            ]);
        });
    }
}
