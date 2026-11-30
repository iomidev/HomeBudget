<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import type { PaginationLink } from '@/types';

defineProps<{
    links: PaginationLink[];
}>();

/** Laravel labels the arrows with HTML entities; show plain text instead. */
function label(link: PaginationLink, index: number, total: number): string {
    if (index === 0) {
        return 'Previous';
    }

    if (index === total - 1) {
        return 'Next';
    }

    return link.label;
}
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="flex flex-wrap items-center gap-1"
        aria-label="Pagination"
    >
        <template v-for="(link, index) in links" :key="index">
            <Button
                v-if="link.url"
                :variant="link.active ? 'default' : 'ghost'"
                size="sm"
                as-child
            >
                <Link :href="link.url" preserve-scroll>{{
                    label(link, index, links.length)
                }}</Link>
            </Button>
            <span v-else class="px-2 text-sm text-muted-foreground">{{
                label(link, index, links.length)
            }}</span>
        </template>
    </nav>
</template>
