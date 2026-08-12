<?php

namespace App\Services;

use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;

class PdfInvoiceService
{
    /**
     * Generate and stream/download a PDF version of an invoice.
     */
    public function generatePdfResponse(Invoice $invoice, bool $download = false): Response
    {
        $invoice->load(['client', 'items.order', 'payments.createdByUser']);

        $pdf = Pdf::loadView('invoices.pdf', [
            'invoice' => $invoice,
            'client' => $invoice->client,
            'items' => $invoice->items,
            'payments' => $invoice->payments,
            'balance' => max(0, $invoice->total_amount - $invoice->paid_amount),
        ]);

        $fileName = "Invoice_{$invoice->invoice_number}.pdf";

        if ($download) {
            return $pdf->download($fileName);
        }

        return $pdf->stream($fileName);
    }
}
