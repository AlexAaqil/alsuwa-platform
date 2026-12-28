<table style="width: 100%; border-collapse: collapse; margin-bottom: 30px;">
    <tr>
        <td style="width: 60%; vertical-align: top;">
            <div style="font-size: 24px; font-weight: 700; color: #1e3a8a; margin-bottom: 4px;">
                {{ $company['name'] }}
            </div>
            @if (!empty($company['tagline']))
                <div style="font-size: 11px; color: #64748b; margin-bottom: 8px;">
                    {{ $company['tagline'] }}
                </div>
            @endif
            <div style="font-size: 11px; color: #334155; line-height: 1.6;">
                @if (!empty($company['address']))
                    {!! nl2br(e($company['address'])) !!}<br>
                @endif
                @if (!empty($company['phone']))
                    {{ $company['phone'] }}<br>
                @endif
                @if (!empty($company['email']))
                    {{ $company['email'] }}<br>
                @endif
                @if (!empty($company['website']))
                    {{ $company['website'] }}
                @endif
            </div>
        </td>
        <td style="width: 40%; vertical-align: top; text-align: right;">
            <div style="font-size: 28px; font-weight: 700; color: #0f172a; letter-spacing: 2px;">
                {{ $documentTitle }}
            </div>
            <div style="font-size: 12px; color: #64748b; margin-top: 4px;">
                {{ $documentReference }}
            </div>
        </td>
    </tr>
</table>

<hr style="border: none; border-top: 2px solid #1e3a8a; margin-bottom: 30px;">