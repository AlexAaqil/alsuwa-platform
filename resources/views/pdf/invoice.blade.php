<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }} {{ $documentReference }}</title>
    <style>
        @page { margin: 16mm 14mm; }

        /* @font-face {
            font-family: 'Nunito Sans';
            src: url('assets/fonts/NunitoSans-Regular.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
        } */
        /*
        @font-face {
            font-family: 'Nunito Sans';
            src: url('{{ public_path('assets/fonts/NunitoSans-SemiBold.ttf') }}') format('truetype');
            font-weight: 600;
            font-style: normal;
        }
        @font-face {
            font-family: 'Nunito Sans';
            src: url('{{ public_path('assets/fonts/NunitoSans-Bold.ttf') }}') format('truetype');
            font-weight: 700;
            font-style: normal;
        }
        @font-face {
            font-family: 'Nunito Sans';
            src: url('{{ public_path('assets/fonts/NunitoSans-ExtraBold.ttf') }}') format('truetype');
            font-weight: 800;
            font-style: normal;
        } */

        body {
            font-family: Times-Roman, Helvetica;
            font-size: 16px;
            font-weight: 400;
            color: #211F20;
            line-height: 1.5;
            background: #ffffff;
        }

        .brand-font {
            font-family: 'Nunito Sans';
        }

        h1, h2, h3 { margin: 0; font-weight: 700; }
        table { border-collapse: collapse; }
        .muted { color: #6e6e73; }
        .accent { color: #3A8701; }
    </style>
</head>
<body>

    @include('pdf.partials.header')

    {{-- Bill To + Meta --}}
    <table style="width: 100%; margin-bottom: 26px;">
        <tr>
            <td style="width: 60%; vertical-align: top; padding-right: 16px;">
                <div class="muted" style="margin-bottom: 4px; font-size: 14px;">Bill To</div>
                <div style="font-weight: 700; color: #211F20;">
                    {{ $recipient['name'] }}
                </div>
                @if (!empty($recipient['contact_name']))
                    <div style="color: #211F20; font-size: 14px;">{{ $recipient['contact_name'] }}</div>
                @endif
                @if (!empty($recipient['email']))
                    <div class="" style="font-size: 14px;">{{ $recipient['email'] }}</div>
                @endif
                @if (!empty($recipient['phone']))
                    <div class="" style="font-size: 14px;">{{ $recipient['phone'] }}</div>
                @endif
                @if (!empty($recipient['address']))
                    <div class="" style="font-size: 14px;">
                        {!! nl2br(e($recipient['address'])) !!}
                    </div>
                @endif
            </td>

            <td style="width: 40%; vertical-align: top;">
                <table style="width: 100%;">
                    <tr>
                        <td class="label" style="font-size: 14px;">Issue Date: </td>
                        <td style="">
                            {{ $document->issue_date->format('jS F Y') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label" style="font-size: 14px;">Due Date: </td>
                        <td style="">
                            {{ $document->due_date->format('jS F Y') }}
                        </td>
                    </tr>
                    <tr>
                        <td class="label" style="font-size: 14px;">Currency: </td>
                        <td style="">
                            {{ $document->currency }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @include('pdf.partials.items-table')
    @include('pdf.partials.totals')

    {{-- Payments (own block — no nesting inside the header table) --}}
    {{-- @if ($document->payments->count() > 0)
        <div style="margin-top: 24px;">
            <div class="label" style="margin-bottom: 6px;">Payments Received</div>
            <table style="width: 100%;">
                <thead>
                    <tr style="background: #F5F5F7; border-bottom: 1px solid #ededed;">
                        <th style="text-align: left; padding: 7px 8px; font-size: 9px; font-weight: 600; color: #6e6e73; text-transform: uppercase; letter-spacing: 0.6px;">Date</th>
                        <th style="text-align: left; padding: 7px 8px; font-size: 9px; font-weight: 600; color: #6e6e73; text-transform: uppercase; letter-spacing: 0.6px;">Reference</th>
                        <th style="text-align: left; padding: 7px 8px; font-size: 9px; font-weight: 600; color: #6e6e73; text-transform: uppercase; letter-spacing: 0.6px;">Method</th>
                        <th style="text-align: right; padding: 7px 8px; font-size: 9px; font-weight: 600; color: #6e6e73; text-transform: uppercase; letter-spacing: 0.6px;">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($document->payments as $payment)
                        <tr style="border-bottom: 1px solid #ededed;">
                            <td style="padding: 7px 8px;">{{ $payment->payment_date->format('M j, Y') }}</td>
                            <td style="padding: 7px 8px;">{{ $payment->reference }}</td>
                            <td style="padding: 7px 8px;">{{ $payment->method->label() }}</td>
                            <td style="padding: 7px 8px; text-align: right; font-weight: 600;">
                                {{ $document->currency }} {{ number_format((float) $payment->amount, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            @if ((float) $document->amount_paid > 0)
                <div style="margin-top: 10px; text-align: right; font-size: 13px; font-weight: 700; color: #B74A00;">
                    Balance due: {{ $document->currency }} {{ number_format((float) $document->balance_due, 2) }}
                </div>
            @endif
        </div>
    @endif --}}

    @if ($document->notes)
        <div style="margin-top: 24px;">
            <div class="label" style="margin-bottom: 4px;">Notes</div>
            <p style="font-size: 11px; margin: 0; white-space: pre-line;">{{ $document->notes }}</p>
        </div>
    @endif

    @if (!empty($terms))
        <div style="margin-top: 20px;">
            <div style="font-weight: 900; margin-bottom: 4px;">Terms &amp; Conditions</div>
            <p style="font-size: 14px; margin: 0; white-space: pre-line;">{{ $terms }}</p>
        </div>
    @endif

    @include('pdf.partials.footer')

    {{-- PAID stamp — page-level fixed overlay, outside all tables --}}
    @if ($isPaid)
        <div style="position: fixed; top: 42%; left: 0; right: 0; text-align: center;
                    font-size: 110px; font-weight: 800; letter-spacing: 22px;
                    color: rgba(58, 135, 1, 0.13); transform: rotate(-28deg);">
            PAID
        </div>
    @endif

</body>
</html>