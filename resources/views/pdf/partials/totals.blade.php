<table style="width: 100%; border-collapse: collapse; margin-top: 10px;">
    <tr>
        <td style="width: 60%;"></td>
        <td style="width: 40%;">
            <table style="width: 100%; border-collapse: collapse;">
                <tr>
                    <td style="padding: 4px 0; font-size: 12px; color: #64748b;">Subtotal</td>
                    <td style="padding: 4px 0; font-size: 12px; color: #0f172a; text-align: right;">
                        {{ $document->currency }} {{ number_format((float) $document->subtotal, 2) }}
                    </td>
                </tr>
                @if ((float) $document->discount_total > 0)
                    <tr>
                        <td style="padding: 4px 0; font-size: 12px; color: #64748b;">Discount</td>
                        <td style="padding: 4px 0; font-size: 12px; color: #0f172a; text-align: right;">
                            − {{ $document->currency }} {{ number_format((float) $document->discount_total, 2) }}
                        </td>
                    </tr>
                @endif
                <tr>
                    <td style="padding: 4px 0; font-size: 12px; color: #64748b;">
                        VAT ({{ number_format((float) $document->tax_rate, 0) }}%)
                    </td>
                    <td style="padding: 4px 0; font-size: 12px; color: #0f172a; text-align: right;">
                        {{ $document->currency }} {{ number_format((float) $document->tax_amount, 2) }}
                    </td>
                </tr>
                <tr>
                    <td style="padding: 10px 0 4px 0; border-top: 2px solid #1e3a8a; font-size: 14px; color: #0f172a; font-weight: 700;">
                        Total
                    </td>
                    <td style="padding: 10px 0 4px 0; border-top: 2px solid #1e3a8a; font-size: 16px; color: #1e3a8a; text-align: right; font-weight: 700;">
                        {{ $document->currency }} {{ number_format((float) $document->total, 2) }}
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>