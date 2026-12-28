<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Order Confirmation {{ $order->reference }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; font-size: 14px; color: #0f172a; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">

    <p>Hello {{ $order->company?->name ?? $order->lead?->fullName() ?? 'there' }},</p>

    <p>
        Thank you for your order. Please find attached order confirmation
        <strong>{{ $order->reference }}</strong> for <strong>{{ $order->title }}</strong>.
    </p>

    <p>
        Total: <strong>{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</strong>.
        @if ($order->expected_delivery)
            Expected delivery: <strong>{{ $order->expected_delivery->format('F j, Y') }}</strong>.
        @endif
    </p>

    @if ($order->description)
        <p style="color: #334155;">{{ $order->description }}</p>
    @endif

    <p>
        We'll be in touch as work progresses. If you have any questions, please reply to this email.
    </p>

    <p>Kind regards,<br>
        <strong>{{ \Modules\System\Models\Setting::get('company_name', 'Alsuwa') }}</strong>
    </p>

    <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 30px 0 20px 0;">

    <p style="font-size: 11px; color: #64748b;">
        {{ \Modules\System\Models\Setting::get('company_name') }}
        @if (\Modules\System\Models\Setting::get('company_email'))
            · {{ \Modules\System\Models\Setting::get('company_email') }}
        @endif
        @if (\Modules\System\Models\Setting::get('company_phone'))
            · {{ \Modules\System\Models\Setting::get('company_phone') }}
        @endif
        @if (\Modules\System\Models\Setting::get('company_website'))
            · {{ \Modules\System\Models\Setting::get('company_website') }}
        @endif
    </p>

</body>
</html>