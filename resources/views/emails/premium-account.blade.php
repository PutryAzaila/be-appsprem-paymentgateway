<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <title>Your Premium Account</title>
    <style>
        body { font-family: sans-serif; background: #f5f5f5; padding: 20px; }
        .card { background: #fff; border-radius: 8px; padding: 32px; max-width: 520px; margin: auto; }
        h2 { color: #1e293b; }
        .account-box { background: #f1f5f9; border-radius: 6px; padding: 16px; margin: 12px 0; }
        .label { font-size: 12px; color: #64748b; text-transform: uppercase; }
        .value { font-size: 16px; font-weight: bold; color: #0f172a; word-break: break-all; }
        .footer { margin-top: 24px; font-size: 12px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="card">
        <h2>Hi, {{ $order->customer->name }}!</h2>
        <p>Thank you for your purchase. Here are your premium account details for <strong>{{ $order->product->name }}</strong>.</p>
        <p>Order: <strong>{{ $order->order_code }}</strong></p>

        @foreach ($accounts as $account)
            <div class="account-box">
                <div class="label">Username / Email</div>
                <div class="value">{{ $account->username }}</div>
                <div class="label" style="margin-top:8px">Password</div>
                <div class="value">{{ $account->password }}</div>
                @if ($account->notes)
                    <div class="label" style="margin-top:8px">Notes</div>
                    <div class="value">{{ $account->notes }}</div>
                @endif
            </div>
        @endforeach

        <p>Please keep this information safe and do not share it with others.</p>
        <p>If you have any issues, please reply to this email.</p>

        <div class="footer">This is an automated message. Do not reply.</div>
    </div>
</body>
</html>
