<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order Confirmation - {{ $order->service_name }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; background-color: #f4f6f9; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .header { background: #0d6efd; color: #ffffff; padding: 25px; text-align: center; }
        .content { padding: 30px; }
        .order-details { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 20px 0; font-size: 14px; }
        .order-details table { width: 100%; border-collapse: collapse; }
        .order-details td { padding: 8px 0; border-bottom: 1px dashed #e2e8f0; }
        .order-details td:last-child { text-align: right; font-weight: bold; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0;">Order Confirmation</h2>
            <p style="margin:5px 0 0 0; opacity:0.9;">Emm Clients Management System</p>
        </div>
        <div class="content">
            <p>Hello <strong>{{ $client->name ?? 'Valued Client' }}</strong>,</p>
            <p>Thank you for placing your order. Below are the details of your new service assignment:</p>

            <div class="order-details">
                <table>
                    <tr>
                        <td>Service Name:</td>
                        <td>{{ $order->service_name }}</td>
                    </tr>
                    <tr>
                        <td>Service Type:</td>
                        <td>{{ ucwords(str_replace('_', ' ', $order->service_type)) }}</td>
                    </tr>
                    <tr>
                        <td>Billing Cycle:</td>
                        <td>{{ ucwords(str_replace('_', ' ', $order->billing_cycle)) }}</td>
                    </tr>
                    <tr>
                        <td>Purchase Date:</td>
                        <td>{{ $order->purchase_date ? $order->purchase_date->format('M d, Y') : date('M d, Y') }}</td>
                    </tr>
                    @if($order->expiry_date)
                    <tr>
                        <td>Expiry Date:</td>
                        <td>{{ $order->expiry_date->format('M d, Y') }}</td>
                    </tr>
                    @endif
                    <tr>
                        <td>Total Amount:</td>
                        <td>${{ number_format($order->amount, 2) }}</td>
                    </tr>
                </table>
            </div>

            <p>If you have any questions regarding this order, please contact our support team.</p>
        </div>
        <div class="footer">
            Emm Clients Management System &bull; Billing & Support Team
        </div>
    </div>
</body>
</html>
