export interface Company {
    id: number;
    uuid: string;
    name: string;
    industry: string | null;
    website: string | null;
    phone: string | null;
    email: string | null;
    address: string | null;
    city: string | null;
    country: string | null;
    notes: string | null;
    is_active: boolean;
    created_at?: string;
    contacts?: Contact[];
    contacts_count?: number;
}

export interface CompanyOption {
    id: number;
    uuid: string;
    name: string;
}

export interface Contact {
    id: number;
    uuid: string;
    company_id: number | null;
    first_name: string;
    last_name: string | null;
    full_name: string;
    email: string | null;
    phone: string | null;
    mobile: string | null;
    position: string | null;
    is_primary: boolean;
    company?: CompanyOption | null;
}

export type LeadStage = 'lead' | 'qualified' | 'proposal' | 'negotiation' | 'customer' | 'lost';

export type LeadSource =
    | 'referral'
    | 'event'
    | 'website_form'
    | 'campaign'
    | 'cold_outreach'
    | 'other';

export interface Lead {
    id: number;
    uuid: string;
    full_name: string;
    company_name: string | null;
    email: string | null;
    phone: string | null;
    mobile: string | null;
    position?: string | null;
    pipeline_stage: LeadStage;
    pipeline_stage_label: string;
    pipeline_stage_color: string;
    source: LeadSource;
    source_label: string;
    estimated_value: string | null;
    currency: string;
    notes?: string | null;
    lost_reason?: string | null;
    is_active: boolean;
    is_terminal?: boolean;
    created_at?: string;
    owner?: { id: number; name: string } | null;
    company?: CompanyOption | null;
}

export interface LeadOptions {
    stages: { value: LeadStage; label: string; color: string; is_terminal: boolean }[];
    active_stages: { value: LeadStage; label: string; color: string }[];
    sources: { value: LeadSource; label: string }[];
}

export interface LeadDefaults {
    pipeline_stage: LeadStage;
    source: LeadSource;
    currency: string;
    is_active: boolean;
    owner_id: number | null;
}

export interface UserOption {
    id: number;
    name: string;
}