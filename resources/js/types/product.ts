interface Category {
    id: number;
    uuid: string;
    name: string;
    slug: string;
    is_active:boolean;
}

export interface Product {
    id: number;
    uuid: string;
    name: string;
    slug: string;
    description: string;
    sku: string;
    type_label: string;
    billing_frequency_label: string;
    pricing_mode_label: string;
    unit_price: number;
    currency: string;
    is_active: boolean;
    categories: Category[];
    created_at: string;
    updated_at: string;
}