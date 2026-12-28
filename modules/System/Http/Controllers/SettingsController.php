<?php

namespace Modules\System\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Modules\System\Models\Setting;

class SettingsController extends Controller
{
    /**
     * Keys managed by this page. Anything else is left alone.
     */
    private const KEYS = [
        // Company
        'company_name',
        'company_tagline',
        'company_address',
        'company_email',
        'company_phone',
        'company_website',

        // Defaults
        'currency',
        'tax_rate',
        'internal_cost_per_hour',

        // Document terms
        'quotation_terms',
        'invoice_terms',
        'invoice_payment_instructions',

        // HR defaults
        'payroll_deductions_percent',
        'annual_leave_days',
    ];

    public function index(): Response
    {
        $values = Setting::query()
            ->whereIn('key', self::KEYS)
            ->pluck('value', 'key')
            ->all();

        return Inertia::render('app/system/settings/Index', [
            'settings' => $this->shape($values),
        ]);
    }

    public function update(): RedirectResponse
    {
        $validated = request()->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'company_tagline' => ['nullable', 'string', 'max:255'],
            'company_address' => ['nullable', 'string', 'max:500'],
            'company_email' => ['nullable', 'email', 'max:255'],
            'company_phone' => ['nullable', 'string', 'max:50'],
            'company_website' => ['nullable', 'string', 'max:255'],

            'currency' => ['required', 'string', 'size:3'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'internal_cost_per_hour' => ['nullable', 'numeric', 'min:0'],

            'quotation_terms' => ['nullable', 'string', 'max:2000'],
            'invoice_terms' => ['nullable', 'string', 'max:2000'],
            'invoice_payment_instructions' => ['nullable', 'string', 'max:2000'],

            'payroll_deductions_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'annual_leave_days' => ['nullable', 'integer', 'min:0', 'max:365'],
        ]);

        foreach (self::KEYS as $key) {
            $value = $validated[$key] ?? null;
            Setting::set($key, $value !== null ? (string) $value : null);
        }

        return back()->with('success', 'Settings saved.');
    }

    /**
     * Cast stored strings into the right types for the frontend.
     */
    private function shape(array $values): array
    {
        return [
            'company_name' => $values['company_name'] ?? '',
            'company_tagline' => $values['company_tagline'] ?? '',
            'company_address' => $values['company_address'] ?? '',
            'company_email' => $values['company_email'] ?? '',
            'company_phone' => $values['company_phone'] ?? '',
            'company_website' => $values['company_website'] ?? '',

            'currency' => $values['currency'] ?? 'KES',
            'tax_rate' => isset($values['tax_rate']) ? (float) $values['tax_rate'] : 16.0,
            'internal_cost_per_hour' => isset($values['internal_cost_per_hour'])
                ? (float) $values['internal_cost_per_hour']
                : null,

            'quotation_terms' => $values['quotation_terms'] ?? '',
            'invoice_terms' => $values['invoice_terms'] ?? '',
            'invoice_payment_instructions' => $values['invoice_payment_instructions'] ?? '',

            'payroll_deductions_percent' => isset($values['payroll_deductions_percent'])
                ? (float) $values['payroll_deductions_percent']
                : null,
            'annual_leave_days' => isset($values['annual_leave_days'])
                ? (int) $values['annual_leave_days']
                : null,
        ];
    }
}