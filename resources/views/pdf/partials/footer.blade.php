<div style="margin-top: 20px;">
    <table style="width: 100%;">
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 16px;">
                @if (!empty($payment_instructions))
                    <div style="font-weight: 900; margin-bottom: 4px;">Payment Instructions</div>
                    <div style="font-size: 14px; white-space: pre-line; line-height: 1.5;">{{ $payment_instructions }}</div>
                @endif
            </td>
        </tr>
    </table>

    <div class="" style="font-size: 14px; margin-top: 20px; line-height: 1.5;">
        Thank you for choosing us. We value your business and look forward to continuing to work with you.
        @php
            $contacts = collect([$company['phone'] ?? null, $company['email'] ?? null])->filter();
        @endphp
        @if ($contacts->isNotEmpty())
            If you have any questions or concerns regarding this invoice or the services provided,
            please feel free to contact us: {{ $contacts->implode(' or ') }}.
        @endif
    </div>
</div>