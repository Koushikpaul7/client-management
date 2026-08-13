<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice #{{ $invoice->invoice_number }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            font-size: 13px;
            line-height: 1.5;
            margin: 0;
            padding: 20px;
        }
        .watermark-stamp {
            position: absolute;
            top: 150px;
            right: 40px;
            font-size: 42px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 10px 20px;
            border: 5px solid;
            border-radius: 8px;
            opacity: 0.25;
            transform: rotate(-15deg);
        }
        .stamp-paid { color: #28a745; border-color: #28a745; }
        .stamp-partially_paid { color: #17a2b8; border-color: #17a2b8; }
        .stamp-unpaid { color: #ffc107; border-color: #ffc107; }
        .stamp-overdue { color: #dc3545; border-color: #dc3545; }

        .header-table {
            width: 100%;
            margin-bottom: 30px;
            border-collapse: collapse;
        }
        .brand-title {
            font-size: 22px;
            font-weight: bold;
            color: #1e293b;
        }
        .invoice-title {
            font-size: 26px;
            font-weight: bold;
            color: #0f172a;
            text-align: right;
        }
        .info-table {
            width: 100%;
            margin-bottom: 25px;
            border-collapse: collapse;
        }
        .info-table td {
            vertical-align: top;
            width: 50%;
        }
        .info-box {
            background: #f8fafc;
            padding: 12px 15px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
        }
        .items-table th {
            background: #1e293b;
            color: #fff;
            padding: 10px;
            text-align: left;
            font-size: 12px;
        }
        .items-table td {
            padding: 10px;
            border-bottom: 1px solid #e2e8f0;
        }
        .totals-table {
            width: 300px;
            float: right;
            border-collapse: collapse;
            margin-bottom: 30px;
        }
        .totals-table td {
            padding: 6px 10px;
        }
        .totals-table .grand-total {
            font-size: 15px;
            font-weight: bold;
            background: #f1f5f9;
            border-top: 2px solid #cbd5e1;
        }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 11px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
        }
        .clear { clear: both; }
    </style>
</head>
<body>
    <!-- Dynamic Status Watermark Stamp -->
    <div class="watermark-stamp stamp-{{ $invoice->status }}">
        {{ str_replace('_', ' ', $invoice->status) }}
    </div>

    <!-- Header -->
    <table class="header-table">
        <tr>
            <td>
                <div class="brand-title">Emm Clients Management System</div>
                <div style="color: #64748b; font-size: 12px;">Billing & Client Services Department</div>
            </td>
            <td>
                <div class="invoice-title">INVOICE</div>
                <div style="text-align: right; color: #475569; font-weight: bold;">#{{ $invoice->invoice_number }}</div>
            </td>
        </tr>
    </table>

    <!-- Billing Info -->
    <table class="info-table">
        <tr>
            <td style="padding-right: 10px;">
                <div class="info-box">
                    <strong style="color: #475569;">Billed To:</strong><br>
                    <strong>{{ $client->name ?? 'Client' }}</strong><br>
                    @if($client && $client->company_name)
                        {{ $client->company_name }}<br>
                    @endif
                    Email: {{ $client->email ?? 'N/A' }}<br>
                    @if($client && $client->phone)
                        Phone: {{ $client->phone }}<br>
                    @endif
                    @if($client && $client->billing_address)
                        Address: {{ $client->billing_address }}
                    @endif
                </div>
            </td>
            <td style="padding-left: 10px;">
                <div class="info-box">
                    <strong style="color: #475569;">Invoice Details:</strong><br>
                    <strong>Invoice #:</strong> {{ $invoice->invoice_number }}<br>
                    <strong>Issue Date:</strong> {{ $invoice->created_at ? $invoice->created_at->format('M d, Y') : date('M d, Y') }}<br>
                    <strong>Due Date:</strong> {{ $invoice->due_date ? $invoice->due_date->format('M d, Y') : 'N/A' }}<br>
                    <strong>Status:</strong> {{ strtoupper(str_replace('_', ' ', $invoice->status)) }}
                </div>
            </td>
        </tr>
    </table>

    <!-- Itemized Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 70%;">Item Description</th>
                <th style="width: 25%; text-align: right;">Amount ($)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $item)
            <tr>
                <td>{{ $idx + 1 }}</td>
                <td>
                    <strong>{{ $item->description }}</strong>
                    @if($item->order)
                        <br><span style="font-size: 11px; color: #64748b;">Linked Service: {{ $item->order->service_name }}</span>
                    @endif
                </td>
                <td style="text-align: right;">${{ number_format($item->amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Balance Breakdown Totals -->
    <table class="totals-table">
        <tr>
            <td><strong>Subtotal:</strong></td>
            <td style="text-align: right;">${{ number_format($invoice->total_amount, 2) }}</td>
        </tr>
        <tr>
            <td><strong>Paid to Date:</strong></td>
            <td style="text-align: right; color: #16a34a;">${{ number_format($invoice->paid_amount, 2) }}</td>
        </tr>
        <tr class="grand-total">
            <td><strong>Balance Due:</strong></td>
            <td style="text-align: right; color: {{ $balance > 0 ? '#dc2626' : '#16a34a' }};">
                ${{ number_format($balance, 2) }}
            </td>
        </tr>
    </table>

    <div class="clear"></div>

    <!-- Payments Ledger Table -->
    @if(count($payments) > 0)
    <div style="margin-top: 30px;">
        <h4 style="margin-bottom: 8px; color: #1e293b; border-bottom: 2px solid #e2e8f0; padding-bottom: 4px;">Payment History Ledger</h4>
        <table class="items-table" style="margin-bottom: 0;">
            <thead>
                <tr>
                    <th>Payment Date</th>
                    <th>Target Service(s)</th>
                    <th>Method</th>
                    <th>Reference</th>
                    <th style="text-align: right;">Amount Paid ($)</th>
                </tr>
            </thead>
            <tbody>
                @foreach($payments as $p)
                <tr>
                    <td>{{ $p->payment_date ? $p->payment_date->format('M d, Y H:i') : 'N/A' }}</td>
                    <td>{{ $invoice->items->map(fn($i) => $i->order->service_name ?? $i->description)->implode(', ') }}</td>
                    <td style="text-transform: uppercase;">{{ str_replace('_', ' ', $p->payment_method) }}</td>
                    <td>{{ $p->transaction_reference ?? 'N/A' }}</td>
                    <td style="text-align: right; color: #16a34a; font-weight: bold;">${{ number_format($p->amount_paid, 2) }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <div class="footer">
        Thank you for your business! If you have any questions regarding this invoice, please contact support@emmclients.com.<br>
        Emm Clients Management System &bull; Generated automatically.
    </div>
</body>
</html>
