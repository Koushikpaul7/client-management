<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $invoice->invoice_number }} Statement</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; background-color: #f4f6f9; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .header { background: #0d6efd; color: #ffffff; padding: 25px; text-align: center; }
        .content { padding: 30px; }
        .invoice-details { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 20px 0; font-size: 14px; }
        .invoice-details table { width: 100%; border-collapse: collapse; }
        .invoice-details td { padding: 8px 0; border-bottom: 1px dashed #e2e8f0; }
        .invoice-details td:last-child { text-align: right; font-weight: bold; }
        .badge-success { color: #198754; }
        .badge-warning { color: #fd7e14; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0;">
                @if($payment)
                    Payment Receipt
                @else
                    Invoice Issued
                @endif
            </h2>
            <p style="margin:5px 0 0 0; opacity:0.9;">Emm Clients Management System</p>
        </div>
        <div class="content">
            <p>Hello <strong>{{ $client->name ?? 'Valued Client' }}</strong>,</p>

            @if($payment)
                <p>Thank you for your payment! A payment of <strong>${{ number_format($payment->amount_paid, 2) }}</strong> has been successfully recorded for Invoice <strong>#{{ $invoice->invoice_number }}</strong>.</p>
            @else
                <p>Please find attached the invoice statement <strong>#{{ $invoice->invoice_number }}</strong> issued for your account.</p>
            @endif

            <div class="invoice-details">
                <table>
                    <tr>
                        <td>Invoice Number:</td>
                        <td>#{{ $invoice->invoice_number }}</td>
                    </tr>
                    <tr>
                        <td>Target Service(s):</td>
                        <td>
                            @foreach($invoice->items as $item)
                                <div>{{ $item->order->service_name ?? $item->description }} (${{ number_format($item->amount, 2) }})</div>
                            @endforeach
                        </td>
                    </tr>
                    <tr>
                        <td>Due Date:</td>
                        <td>{{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td>Total Invoice Amount:</td>
                        <td>${{ number_format($invoice->total_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Total Amount Paid:</td>
                        <td class="badge-success">${{ number_format($invoice->paid_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td>Remaining Balance Due:</td>
                        <td class="badge-warning">${{ number_format(max(0, $invoice->total_amount - $invoice->paid_amount), 2) }}</td>
                    </tr>
                    <tr>
                        <td>Invoice Status:</td>
                        <td>{{ strtoupper(str_replace('_', ' ', $invoice->status)) }}</td>
                    </tr>
                </table>
            </div>

            <p style="font-size: 13px; color: #4b5563;">
                <i class="bi bi-paperclip"></i> A copy of your PDF invoice is attached to this email for your records.
            </p>
        </div>
        <div class="footer">
            Emm Clients Management System &bull; Accounts & Billing Team
        </div>
    </div>
</body>
</html>
