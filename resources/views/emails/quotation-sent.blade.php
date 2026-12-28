<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Quotation {{ $quotation->reference }}</title>
</head>
<body style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Arial, sans-serif; font-size: 14px; color: #0f172a; line-height: 1.6; max-width: 600px; margin: 0 auto; padding: 20px;">

    <p>Hello {{ $quotation->company?->name ?? $quotation->lead?->fullName() ?? 'there' }},</p>

    <p>
        Please find attached quotation <strong>{{ $quotation->reference }}</strong>
        for <strong>{{ $quotation->title }}</strong>.
    </p>

    <p>
        The total is <strong>{{ $quotation->currency }} {{ number_format((float) $quotation->total, 2) }}</strong>.
        @if ($quotation->valid_until)
            This quotation is valid until <strong>{{ $quotation->valid_until->format('F j, Y') }}</strong>.
        @endif
    </p>

    @if ($quotation->description)
        <p style="color: #334155;">{{ $quotation->description }}</p>
    @endif

    <p>
        The full quotation is attached as a PDF. If you have any questions or would like to proceed,
        please reply to this email and we'll get started.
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