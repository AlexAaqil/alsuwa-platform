<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }} {{ $documentReference }}</title>
    <style>
        @page { margin: 30px 40px; }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #0f172a;
            line-height: 1.5;
        }
        h1, h2, h3 { margin: 0; }
    </style>
</head>
<body>
    @include('pdf.partials.header')

    <table style="width: 100%; margin-bottom: 30px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                    INVOICE
                </div>
                <div style="font-size: 13px; font-weight: 700; color: #0f172a;">
                    {{ $recipient['name'] }}
                </div>
                @if (!empty($recipient['contact_name']))
                    <div style="font-size: 12px; color: #334155;">{{ $recipient['contact_name'] }}</div>
                @endif
                @if (!empty($recipient['email']))
                    <div style="font-size: 11px; color: #64748b;">{{ $recipient['email'] }}</div>
                @endif
                @if (!empty($recipient['phone']))
                    <div style="font-size: 11px; color: #64748b;">{{ $recipient['phone'] }}</div>
                @endif
                @if (!empty($recipient['address']))
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;">{!! nl2br(e($recipient['address'])) !!}</div>
                @endif
            </td>
            <td style="width: 50%; vertical-align: top; text-align: right;">
                <table style="margin-left: auto; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 2px 12px 2px 0; font-size: 11px; color: #64748b; text-align: right;">Issue Date</td>
                        <td style="padding: 2px 0; font-size: 12px; color: #0f172a; text-align: right; font-weight: 600;">
                            {{ $document->issue_date->format('F j, Y') }}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 2px 12px 2px 0; font-size: 11px; color: #64748b; text-align: right;">Due Date</td>
                        <td style="padding: 2px 0; font-size: 12px; color: #0f172a; text-align: right; font-weight: 600;">
                            {{ $document->due_date->format('F j, Y') }}
                        </td>
                    </tr>

                    <tr>
                        <td style="padding: 2px 12px 2px 0; font-size: 11px; color: #64748b; text-align: right;">Currency</td>
                        <td style="padding: 2px 0; font-size: 12px; color: #0f172a; text-align: right; font-weight: 600;">
                            {{ $document->currency }}
                        </td>
                    </tr>
                    
                    @if ($document->payments->count() > 0)
                        <div style="margin-top: 30px;">
                            <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 6px;">
                                Payments received
                            </div>
                            <table style="width: 100%; border-collapse: collapse;">
                                <thead>
                                    <tr style="background-color: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                                        <th style="text-align: left; padding: 6px 8px; font-size: 11px;">Date</th>
                                        <th style="text-align: left; padding: 6px 8px; font-size: 11px;">Reference</th>
                                        <th style="text-align: left; padding: 6px 8px; font-size: 11px;">Method</th>
                                        <th style="text-align: right; padding: 6px 8px; font-size: 11px;">Amount</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($document->payments as $payment)
                                        <tr style="border-bottom: 1px solid #f1f5f9;">
                                            <td style="padding: 6px 8px; font-size: 12px;">{{ $payment->payment_date->format('M j, Y') }}</td>
                                            <td style="padding: 6px 8px; font-size: 12px;">{{ $payment->reference }}</td>
                                            <td style="padding: 6px 8px; font-size: 12px;">{{ $payment->method->label() }}</td>
                                            <td style="padding: 6px 8px; font-size: 12px; text-align: right;">{{ $document->currency }} {{ number_format((float) $payment->amount, 2) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif

                    @if ((float) $document->amount_paid > 0)
                        <div style="margin-top: 10px; font-size: 14px; text-align: right;">
                            <strong>Balance due: {{ $document->currency }} {{ number_format((float) $document->balance_due, 2) }}</strong>
                        </div>
                    @endif

                    @if ($isPaid)
                        <div style="position: absolute; top: 40%; left: 25%; font-size: 100px; color: rgba(34, 197, 94, 0.15); transform: rotate(-30deg); font-weight: bold; letter-spacing: 20px;">
                            PAID
                        </div>
                    @endif
                </table>
            </td>
        </tr>
    </table>

    <div style="margin-bottom: 24px;">
        <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
            Subject
        </div>
        <h2 style="font-size: 16px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">
            {{ $document->title }}
        </h2>
        @if ($document->description)
            <p style="font-size: 12px; color: #334155; margin: 0; white-space: pre-line;">
                {{ $document->description }}
            </p>
        @endif
    </div>

    @include('pdf.partials.items-table')
    @include('pdf.partials.totals')

    @if ($document->notes)
        <div style="margin-top: 30px;">
            <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Notes</div>
            <p style="font-size: 12px; color: #334155; margin: 0; white-space: pre-line;">{{ $document->notes }}</p>
        </div>
    @endif

    @if ($document->terms)
        <div style="margin-top: 20px;">
            <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Terms & Conditions</div>
            <p style="font-size: 12px; color: #334155; margin: 0; white-space: pre-line;">{{ $document->terms }}</p>
        </div>
    @endif

    @include('pdf.partials.footer')
</body>
</html>