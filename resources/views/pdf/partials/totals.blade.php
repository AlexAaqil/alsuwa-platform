<div class="totals__wrapper">
    <table style="width: 100%; margin-top: 16px;">
        <tr>
            {{-- Left: subtotal / discount / VAT / grand total --}}
            <td style="width: 60%; vertical-align: top;">
                <table style="width: 100%;">
                    <tr>
                        <td class="label" style="text-align: left; padding: 3px 0;">Subtotal</td>
                        <td style="font-weight: 600;">
                            {{ number_format((float) $document->subtotal) }}
                        </td>
                    </tr>
                    @if ((float) $document->discount_total > 0)
                        <tr>
                            <td class="label" style="text-align: left; padding: 3px 0;">Discount</td>
                            <td style="font-weight: 600;">
                                {{ number_format((float) $document->discount_total) }}
                            </td>
                        </tr>
                    @endif
                    <tr>
                        <td class="label" style="text-align: left; padding: 3px 0;">
                            VAT ({{ number_format((float) $document->tax_rate, 0) }}%)
                        </td>
                        <td style="font-weight: 600;">
                            {{ number_format((float) $document->tax_amount) }}
                        </td>
                    </tr>
                    <tr>
                        <td style="padding: 6px 0; font-weight: 900; color: #3A8701;">
                            GRAND TOTAL
                        </td>
                        <td style="font-weight: 900; color: #3A8701;">
                            {{ number_format((float) $document->total) }}
                        </td>
                    </tr>
                </table>
            </td>

            {{-- Right: paid / balance due --}}
            <td style="width: 40%; vertical-align: top;">
                @if ((float) $document->amount_paid > 0)
                    <table style="width: 100%;">
                        <tr>
                            <td class="label" style="text-align: left; padding: 3px 0;">Paid</td>
                            <td style="text-align: right; font-weight: 600; padding: 3px 0; color: #3A8701;">
                                {{ number_format((float) $document->amount_paid) }}
                            </td>
                        </tr>
                        <tr>
                            <td class="label" style="text-align: left; padding: 4px 0;">Balance Due</td>
                            <td style="text-align: right; font-weight: 800; padding: 4px 0;">
                                {{ number_format((float) $document->balance_due) }}
                            </td>
                        </tr>
                    </table>
                @endif
            </td>
        </tr>
    </table>
</div>