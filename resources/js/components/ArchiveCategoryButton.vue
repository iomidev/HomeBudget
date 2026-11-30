<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import CategoryArchiveController from '@/actions/App/Http/Controllers/CategoryArchiveController';
import { Button } from '@/components/ui/button';
import type { CategoryListItem } from '@/types';

defineProps<{
    category: CategoryListItem;
}>();
</script>

<template>
    <Button variant="ghost" size="sm" as-child>
        <Link
            v-if="category.archived"
            :href="CategoryArchiveController.destroy(category.id)"
            as="button"
            preserve-scroll
            data-test="unarchive-category-button"
            >Unarchive</Link
        >
        <Link
            v-else
            :href="CategoryArchiveController.store(category.id)"
            as="button"
            preserve-scroll
            data-test="archive-category-button"
            >Archive</Link
        >
    </Button>
</template>
