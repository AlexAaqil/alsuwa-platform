<table style="width: 100%; margin-bottom: 26px;">
    <tr>
        <td style="vertical-align: top; width: 60%;">
            <div style="font-size: 28px; font-weight: 800; color: #3A8701; letter-spacing: 2px; line-height: 1;">
                {{ $documentTitle }}
            </div>
            <div style="font-weight: 600; color: #211F20; margin-top: 6px;">
                {{ $documentReference }}
            </div>
        </td>

        <td style="vertical-align: top; width: 40%;">
            <div style="font-size: 18px; font-weight: 800; color: #211F20; letter-spacing: 0.2px;">
                {{ $company['name'] }}
            </div>
            <div class="font-size: 14px" style="margin-top: 4px;">
                @if (!empty($company['website'])){{ $company['website'] }}<br>@endif
                @if (!empty($company['email'])){{ $company['email'] }}<br>@endif
                @if (!empty($company['phone'])){{ $company['phone'] }}<br>@endif
                @if (!empty($company['address'])){{ $company['address'] }}@endif
            </div>
        </td>
    </tr>
</table>
<div style="border-bottom: 1px solid #ededed; margin-bottom: 22px;"></div>