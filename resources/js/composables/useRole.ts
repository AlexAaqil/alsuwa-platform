import { usePage } from '@inertiajs/vue3';
import type { AuthUser } from '@/types/auth';

export function useRole() {
    const page = usePage();

    const user = (): AuthUser | null => {
        return (page.props.auth as { user: AuthUser | null }).user;
    };

    const hasRole = (role: string): boolean => {
        const u = user();
        if (!u) return false;
        return u.roles.includes(role);
    };

    const hasAnyRole = (roles: string[]): boolean => {
        const u = user();
        if (!u) return false;
        return roles.some((role) => u.roles.includes(role));
    };

    const isSuperAdmin = (): boolean => hasRole('super_admin');

    const isAdmin = (): boolean => hasRole('admin');

    return { hasRole, hasAnyRole, isSuperAdmin, isAdmin };
}