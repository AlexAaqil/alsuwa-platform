<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $documentTitle }} {{ $documentReference }}</title>
    <style>
        @page {
            margin: 30px 40px;
        }
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 12px;
            color: #0f172a;
            line-height: 1.5;
        }
        h1, h2, h3 {
            margin: 0;
        }
    </style>
</head>
<body>
    @include('pdf.partials.header')

    {{-- Client / recipient block --}}
    <table style="width: 100%; margin-bottom: 30px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                    Prepared for
                </div>
                <div style="font-size: 13px; font-weight: 700; color: #0f172a;">
                    {{ $recipient['name'] }}
                </div>
                @if (!empty($recipient['contact_name']))
                    <div style="font-size: 12px; color: #334155;">
                        {{ $recipient['contact_name'] }}
                    </div>
                @endif
                @if (!empty($recipient['email']))
                    <div style="font-size: 11px; color: #64748b;">
                        {{ $recipient['email'] }}
                    </div>
                @endif
                @if (!empty($recipient['phone']))
                    <div style="font-size: 11px; color: #64748b;">
                        {{ $recipient['phone'] }}
                    </div>
                @endif
                @if (!empty($recipient['address']))
                    <div style="font-size: 11px; color: #64748b; margin-top: 4px;">
                        {!! nl2br(e($recipient['address'])) !!}
                    </div>
                @endif
            </td>
            <td style="width: 50%; vertical-align: top; text-align: right;">
                <table style="margin-left: auto; border-collapse: collapse;">
                    <tr>
                        <td style="padding: 2px 12px 2px 0; font-size: 11px; color: #64748b; text-align: right;">Issue date</td>
                        <td style="padding: 2px 0; font-size: 12px; color: #0f172a; text-align: right; font-weight: 600;">
                            {{ $document->issue_date->format('F j, Y') }}
                        </td>
                    </tr>
                    @if ($document->valid_until)
                        <tr>
                            <td style="padding: 2px 12px 2px 0; font-size: 11px; color: #64748b; text-align: right;">Valid until</td>
                            <td style="padding: 2px 0; font-size: 12px; color: #0f172a; text-align: right; font-weight: 600;">
                                {{ $document->valid_until->format('F j, Y') }}
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td style="padding: 2px 12px 2px 0; font-size: 11px; color: #64748b; text-align: right;">Currency</td>
                        <td style="padding: 2px 0; font-size: 12px; color: #0f172a; text-align: right; font-weight: 600;">
                            {{ $document->currency }}
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- Title and description --}}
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

    {{-- Items --}}
    @include('pdf.partials.items-table')

    {{-- Totals --}}
    @include('pdf.partials.totals')

    {{-- Notes --}}
    @if ($document->notes)
        <div style="margin-top: 30px;">
            <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                Notes
            </div>
            <p style="font-size: 12px; color: #334155; margin: 0; white-space: pre-line;">
                {{ $document->notes }}
            </p>
        </div>
    @endif

    {{-- Terms --}}
    @if ($document->terms)
        <div style="margin-top: 20px;">
            <div style="font-size: 10px; color: #64748b; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">
                Terms & Conditions
            </div>
            <p style="font-size: 12px; color: #334155; margin: 0; white-space: pre-line;">
                {{ $document->terms }}
            </p>
        </div>
    @endif

    {{-- Signature block --}}
    <div style="margin-top: 50px;">
        <table style="width: 100%;">
            <tr>
                <td style="width: 50%; padding-right: 20px;">
                    <div style="border-top: 1px solid #0f172a; padding-top: 6px; margin-top: 40px;">
                        <div style="font-size: 11px; color: #64748b;">
                            Accepted by (client)
                        </div>
                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                            Name, signature and date
                        </div>
                    </div>
                </td>
                <td style="width: 50%; padding-left: 20px;">
                    <div style="border-top: 1px solid #0f172a; padding-top: 6px; margin-top: 40px;">
                        <div style="font-size: 11px; color: #64748b;">
                            For {{ $company['name'] }}
                        </div>
                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                            Name, signature and date
                        </div>
                    </div>
                </td>
            </tr>
        </table>
    </div>

    @include('pdf.partials.footer')
</body>
</html>