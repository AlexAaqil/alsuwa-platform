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