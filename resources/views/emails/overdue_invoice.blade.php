<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Overdue Invoice Reminder</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; background-color: #f4f6f9; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .header { background: #991b1b; color: #ffffff; padding: 25px; text-align: center; }
        .content { padding: 30px; }
        .details-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin: 20px 0; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0;">OVERDUE INVOICE NOTICE</h2>
            <p style="margin:5px 0 0 0; opacity:0.9;">Emm Clients Management System</p>
        </div>
        <div class="content">
            <p>Hello <strong>{{ $invoice->client->name ?? 'Valued Client' }}</strong>,</p>

            <p>This is a formal reminder that payment for <strong>Invoice #{{ $invoice->invoice_number }}</strong> is past due.</p>

            <div class="details-box">
                <table style="width:100%;">
                    <tr>
                        <td><strong>Invoice Number:</strong></td>
                        <td>#{{ $invoice->invoice_number }}</td>
                    </tr>
                    <tr>
                        <td><strong>Due Date:</strong></td>
                        <td style="color:#dc2626; font-weight:bold;">{{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Total Amount:</strong></td>
                        <td>${{ number_format($invoice->total_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Paid to Date:</strong></td>
                        <td style="color:#16a34a;">${{ number_format($invoice->paid_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Remaining Dues:</strong></td>
                        <td style="color:#dc2626; font-weight:bold; font-size:16px;">
                            ${{ number_format(max(0, $invoice->total_amount - $invoice->paid_amount), 2) }}
                        </td>
                    </tr>
                </table>
            </div>

            <p>We have attached the formal PDF invoice receipt to this email for your convenience. Please submit payment as soon as possible to avoid service disruption.</p>
        </div>
        <div class="footer">
            Emm Clients Management System &bull; Billing & Collections Department
        </div>
    </div>
</body>
</html>
