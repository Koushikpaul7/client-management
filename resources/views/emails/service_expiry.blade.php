<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Service Expiry Notice</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; background-color: #f4f6f9; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .header { background: #1e293b; color: #ffffff; padding: 25px; text-align: center; }
        .content { padding: 30px; }
        .badge { display: inline-block; padding: 6px 12px; border-radius: 4px; font-weight: bold; font-size: 12px; text-transform: uppercase; }
        .badge-warning { background: #f59e0b; color: #ffffff; }
        .badge-danger { background: #ef4444; color: #ffffff; }
        .details-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin: 20px 0; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
        .btn { display: inline-block; background: #2563eb; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 6px; font-weight: bold; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0;">Emm Clients Management System</h2>
            <p style="margin:5px 0 0 0; opacity:0.8;">Service Expiration Notice</p>
        </div>
        <div class="content">
            <p>Hello <strong>{{ $order->client->name ?? 'Valued Client' }}</strong>,</p>

            <p>This is an automated notification regarding your subscription service.
            @if($stage === 'expiry_30d')
                <span class="badge badge-warning">30 Days Notice</span>
                Your service will expire in 30 days.
            @elseif($stage === 'expiry_15d')
                <span class="badge badge-warning">15 Days Notice</span>
                Your service will expire in 15 days.
            @else
                <span class="badge badge-danger">Urgent 3-Day Notice</span>
                Your service is expiring in 3 days!
            @endif
            </p>

            <div class="details-box">
                <table style="width:100%;">
                    <tr>
                        <td><strong>Service Name:</strong></td>
                        <td>{{ $order->service_name }}</td>
                    </tr>
                    <tr>
                        <td><strong>Service Type:</strong></td>
                        <td>{{ strtoupper(str_replace('_', ' ', $order->service_type)) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Billing Cycle:</strong></td>
                        <td>{{ ucfirst($order->billing_cycle) }}</td>
                    </tr>
                    <tr>
                        <td><strong>Expiration Date:</strong></td>
                        <td style="color:#ef4444; font-weight:bold;">{{ $order->expiry_date ? $order->expiry_date->format('M d, Y') : 'N/A' }}</td>
                    </tr>
                    <tr>
                        <td><strong>Renewal Amount:</strong></td>
                        <td>${{ number_format($order->amount, 2) }}</td>
                    </tr>
                </table>
            </div>

            <p>Please ensure your invoice is settled prior to the expiration date to avoid service interruption or suspension.</p>
        </div>
        <div class="footer">
            Emm Clients Management System &bull; Automatically generated notification.
        </div>
    </div>
</body>
</html>
