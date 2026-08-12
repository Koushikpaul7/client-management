<?php

namespace App\Services;

use App\Models\Client;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Generate the next sequential invoice number for the current year.
     * Example: INV-2026-0001
     */
    public function generateInvoiceNumber(): string
    {
        $year = date('Y');
        $prefix = "INV-{$year}-";

        $latestInvoice = Invoice::where('invoice_number', 'like', "{$prefix}%")
            ->orderBy('id', 'desc')
            ->first();

        if (! $latestInvoice) {
            return "{$prefix}0001";
        }

        $lastSeq = (int) substr($latestInvoice->invoice_number, -4);
        $nextSeq = str_pad((string) ($lastSeq + 1), 4, '0', STR_PAD_LEFT);

        return "{$prefix}{$nextSeq}";
    }

    /**
     * Create a single or consolidated multi-service invoice with locked item pricing.
     *
     * @param  array<int, array{order_id?: int|null, description: string, amount: float}>  $items
     */
    public function createInvoice(Client $client, array $items, string $dueDate): Invoice
    {
        return DB::transaction(function () use ($client, $items, $dueDate) {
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

            return $invoice;
        });
    }
}
