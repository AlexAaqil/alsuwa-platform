<table style="width: 100%; border-collapse: collapse; margin-bottom: 20px;">
    <thead>
        <tr style="background-color: #f8fafc; border-bottom: 2px solid #1e3a8a;">
            <th style="text-align: left; padding: 10px 8px; font-size: 11px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px;">
                Description
            </th>
            <th style="text-align: right; padding: 10px 8px; font-size: 11px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; width: 60px;">
                Qty
            </th>
            <th style="text-align: left; padding: 10px 8px; font-size: 11px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; width: 60px;">
                Unit
            </th>
            <th style="text-align: right; padding: 10px 8px; font-size: 11px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; width: 110px;">
                Unit price
            </th>
            <th style="text-align: right; padding: 10px 8px; font-size: 11px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; width: 70px;">
                Disc.
            </th>
            <th style="text-align: right; padding: 10px 8px; font-size: 11px; font-weight: 700; color: #0f172a; text-transform: uppercase; letter-spacing: 0.5px; width: 110px;">
                Line total
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach ($document->items as $item)
            <tr style="border-bottom: 1px solid #e2e8f0;">
                <td style="padding: 10px 8px; font-size: 12px; color: #0f172a; vertical-align: top;">
                    {{ $item->description }}
                    @if ($item->product)
                        <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                            {{ $item->product->name }}
                        </div>
                    @endif
                </td>
                <td style="padding: 10px 8px; font-size: 12px; color: #0f172a; text-align: right;">
                    {{ rtrim(rtrim(number_format((float) $item->quantity, 2, '.', ''), '0'), '.') }}
                </td>
                <td style="padding: 10px 8px; font-size: 12px; color: #64748b;">
                    {{ $item->unit ?? '—' }}
                </td>
                <td style="padding: 10px 8px; font-size: 12px; color: #0f172a; text-align: right;">
                    {{ $document->currency }} {{ number_format((float) $item->unit_price, 2) }}
                </td>
                <td style="padding: 10px 8px; font-size: 12px; color: #64748b; text-align: right;">
                    @if ((float) $item->discount_percent > 0)
                        {{ number_format((float) $item->discount_percent, 2) }}%
                    @else
                        —
                    @endif
                </td>
                <td style="padding: 10px 8px; font-size: 12px; color: #0f172a; text-align: right; font-weight: 600;">
                    {{ $document->currency }} {{ number_format((float) $item->line_total, 2) }}
                </td>
            </tr>
        @endforeach
    </tbody>
</table>