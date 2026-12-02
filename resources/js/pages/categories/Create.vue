<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import CategoryForm from '@/components/CategoryForm.vue';
import Heading from '@/components/Heading.vue';
import { create, index } from '@/routes/categories';
import type { ParentCategoryOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Categories', href: index() },
            { title: 'New category', href: create() },
        ],
    },
});

defineProps<{
    parents: ParentCategoryOption[];
}>();
</script>

<template>
    <Head title="New category" />

    <div class="max-w-xl space-y-6 px-4 py-6">
        <Heading
            title="New category"
            description="Add a main category, or a subcategory under one of the same type"
        />

        <CategoryForm
            :form="CategoryController.store.form()"
            :parents="parents"
            submit-label="Create category"
        />
    </div>
</template>
