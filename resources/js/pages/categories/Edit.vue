<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import CategoryController from '@/actions/App/Http/Controllers/CategoryController';
import CategoryForm from '@/components/CategoryForm.vue';
import Heading from '@/components/Heading.vue';
import { index } from '@/routes/categories';
import type { EditableCategory, ParentCategoryOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Categories', href: index() }],
    },
});

defineProps<{
    category: EditableCategory;
    parents: ParentCategoryOption[];
}>();
</script>

<template>
    <Head :title="`Edit ${category.name}`" />

    <div class="max-w-xl space-y-6 px-4 py-6">
        <Heading
            :title="`Edit ${category.name}`"
            description="Rename the category, change its type or move it"
        />

        <CategoryForm
            :form="CategoryController.update.form(category.id)"
            :parents="parents"
            :category="category"
            submit-label="Save"
        />
    </div>
</template>
