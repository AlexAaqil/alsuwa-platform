<table style="width: 100%;">
    <thead>
        <tr style="background: #F5F5F7; border-bottom: 1px solid #ededed;">
            <th style="width: 60%; font-size: 14px; text-align: left; padding: 4px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.6px;">
                Description
            </th>
            <th style="width: 40%; font-size: 14px; text-align: left; padding: 4px 0; font-weight: 600; text-transform: uppercase; letter-spacing: 0.6px;">
                Price (KES)
            </th>
        </tr>
    </thead>
    <tbody>
        @foreach ($document->items as $item)
            <tr style="border-bottom: 1px solid #ededed;">
                <td style="width: 60%; padding: 4px 8px; vertical-align: top;">
                    <div style="">{{ $item->description }}</div>
                    @if ($item->product)
                        <div class="" style=" margin-top: 2px;">{{ $item->product->name }}</div>
                    @endif
                </td>
                <td style="width: 40%; padding: 4px 0; vertical-align: top; white-space: nowrap;">
                    {{ number_format((float) $item->unit_price) }}
                </td>
            </tr>
        @endforeach

        {{-- Grand total anchor row --}}
        <tr style="border-bottom: 1px solid #ededed;">
            <td style="width: 60%; font-size: 14px; padding: 8px 8px; font-weight: 900; text-transform: uppercase;">Total</td>
            <td style="width: 40%; font-size: 14px; padding: 10px 0; font-weight: 900; white-space: nowrap;">
                {{ number_format((float) $document->total) }}
            </td>
        </tr>
    </tbody>
</table>