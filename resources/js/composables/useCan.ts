import { usePage } from '@inertiajs/vue3';

export function useCan() {
    const page = usePage();
    
    const can = (permission: string): boolean => {
        const user = page.props.auth.user;
        if (!user) return false;
        if (user.can_do_anything) return true;
        return user.permissions.includes(permission);
    };

    return {can};
}