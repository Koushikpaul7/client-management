<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $emailSubject }}</title>
    <style>
        body { font-family: Arial, sans-serif; color: #333; background-color: #f4f6f9; margin: 0; padding: 20px; }
        .container { max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 10px rgba(0,0,0,0.05); }
        .header { background: #2563eb; color: #ffffff; padding: 25px; text-align: center; }
        .content { padding: 30px; }
        .message-body { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 20px; margin: 20px 0; font-size: 14px; white-space: pre-line; }
        .footer { text-align: center; padding: 20px; font-size: 12px; color: #64748b; border-top: 1px solid #e2e8f0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h2 style="margin:0;">Emm Clients Management System</h2>
            <p style="margin:5px 0 0 0; opacity:0.9;">Administrative Notice</p>
        </div>
        <div class="content">
            <p>Hello <strong>{{ $client->name ?? 'Valued Client' }}</strong>,</p>

            <div class="message-body">
                {{ $messageBody }}
            </div>
        </div>
        <div class="footer">
            Emm Clients Management System &bull; Administrative Team
        </div>
    </div>
</body>
</html>
