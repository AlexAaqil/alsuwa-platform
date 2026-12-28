export interface Settings {
    company_name: string;
    company_tagline: string;
    company_address: string;
    company_email: string;
    company_phone: string;
    company_website: string;

    currency: string;
    tax_rate: number;
    internal_cost_per_hour: number | null;

    quotation_terms: string;
    invoice_terms: string;
    invoice_payment_instructions: string;

    payroll_deductions_percent: number | null;
    annual_leave_days: number | null;
}