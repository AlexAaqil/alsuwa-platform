export interface Role {
    uuid: string;
    name: string;
}

export type User = {
    uuid: string;
    name: string;
    email: string;
    phone: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;

    status: string;
    status_label: string;
    roles: Role[];
    permissions: string[];
    can_do_anything: boolean;
    [key: string]: unknown;
};

export interface AuthUser {
    uuid: string;
    name: string;
    email: string;
    phone: string | null;
    roles: string[];              // ['super_admin', 'admin']
    permissions: string[];        // ['users.view', 'users.update', ...]
    can_do_anything: boolean;
}

export type Auth = {
    user: User | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
