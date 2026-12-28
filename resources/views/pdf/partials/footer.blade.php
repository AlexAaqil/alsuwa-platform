<div style="margin-top: 40px; padding-top: 20px; border-top: 1px solid #e2e8f0; font-size: 10px; color: #64748b; text-align: center;">
    {{ $company['name'] }}
    @if (!empty($company['website']))
        · {{ $company['website'] }}
    @endif
    @if (!empty($company['email']))
        · {{ $company['email'] }}
    @endif
</div>