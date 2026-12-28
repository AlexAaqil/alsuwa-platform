
<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import quotationRoutes from '@/routes/sales/quotations';
import orderRoutes from '@/routes/sales/orders';

interface Props {
    currentPage: 'quotations' | 'orders';
}
const props = defineProps<Props>();

const allLinks = [
    {
        name: 'Quotations',
        href: quotationRoutes.index().url,
        key: 'quotations',
    },
    {
        name: 'Orders',
        href: orderRoutes.index().url,
        key: 'orders',
    }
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