<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import companyRoutes from '@/routes/crm/companies';
import contactRoutes from '@/routes/crm/contacts';
import leadRoutes from '@/routes/crm/leads';

interface Props {
    currentPage: 'companies' | 'contacts' | 'leads';
}
const props = defineProps<Props>();

const allLinks = [
    {
        name: 'Companies',
        href: companyRoutes.index().url,
        key: 'companies',
    },
    {
        name: 'Contacts',
        href: contactRoutes.index().url,
        key: 'contacts',
    },
    {
        name: 'Leads',
        href: leadRoutes.index().url,
        key: 'leads',
    },
] as const;
</script>

<template>
    <div class="users__breadcrumbs pb-4 w-full border-b border-sidebar-border/80" aria-label="Breadcrumb">
        <ol class="flex items-center gap-2 text-sm">
            <li
                v-for="(item, idx) in allLinks"
                :key="item.key"
                class="flex items-center gap-2"
            >
                <Link
                    :href="item.href"
                    class="transition-colors"
                    :class="{
                        'text-foreground font-semibold pointer-events-none': currentPage === item.key,
                        'text-muted-foreground hover:text-foreground': currentPage !== item.key,
                    }"
                >
                    {{ item.name }}
                </Link>

                <span
                    v-if="idx < allLinks.length - 1"
                    class="text-muted-foreground"
                >
                    /
                </span>
            </li>
        </ol>
    </div>
</template>