<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(protected PaymentService $paymentService) {}

    /**
     * Generate the next sequential invoice number for the current year.
     * Example: INV-2026-0001
     */
    /**
     * Generate the next sequential invoice number for the current year.
     * Example: INV-2026-0001
     */
    public function generateInvoiceNumber(): string
    {
        $year = date('Y');
        $prefix = "INV-{$year}-";

        $latestInvoice = Invoice::withTrashed()
            ->where('invoice_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        $seq = 1;
        if ($latestInvoice) {
            $lastSeq = (int) substr($latestInvoice->invoice_number, -4);
            $seq = $lastSeq + 1;
        }

        do {
            $nextSeq = str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $candidate = "{$prefix}{$nextSeq}";
            $exists = Invoice::withTrashed()->where('invoice_number', $candidate)->exists();
            if ($exists) {
                $seq++;
            }
        } while ($exists);

        return $candidate;
    }

    /**
     * Create a single or consolidated multi-service invoice with locked item pricing,
     * with optional initial payment recording.
     *
     * @param  array<int, array{order_id?: int|null, description: string, amount: float}>  $items
     * @param  array{amount_paid?: float|null, payment_method?: string|null, transaction_reference?: string|null, payment_date?: string|null}|null  $initialPayment
     */
    public function createInvoice(Client $client, array $items, string $dueDate, ?array $initialPayment = null): Invoice
    {
        return DB::transaction(function () use ($client, $items, $dueDate, $initialPayment) {
            $invoiceNumber = $this->generateInvoiceNumber();

            $totalAmount = array_reduce($items, fn ($sum, $item) => $sum + (float) $item['amount'], 0.0);

            $invoice = Invoice::create([
                'client_id' => $client->id,
                'invoice_number' => $invoiceNumber,
                'total_amount' => $totalAmount,
                'paid_amount' => 0.00,
                'status' => 'unpaid',
                'due_date' => $dueDate,
            ]);

            foreach ($items as $itemData) {
                InvoiceItem::create([
                    'invoice_id' => $invoice->id,
                    'order_id' => $itemData['order_id'] ?? null,
                    'description' => $itemData['description'],
                    'amount' => $itemData['amount'],
                ]);
            }

            if (! empty($initialPayment['amount_paid']) && (float) $initialPayment['amount_paid'] > 0) {
                $this->paymentService->recordPayment(
                    $invoice,
                    (float) $initialPayment['amount_paid'],
                    $initialPayment['payment_method'] ?? 'bank_transfer',
                    $initialPayment['transaction_reference'] ?? null,
                    $initialPayment['payment_date'] ?? null,
                    session('user_id')
                );
            }

            return $invoice;
        });
    }
}
