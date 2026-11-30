<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import ArchiveCategoryButton from '@/components/ArchiveCategoryButton.vue';
import DeleteCategoryButton from '@/components/DeleteCategoryButton.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { create, edit, index } from '@/routes/categories';
import type { CategoryType, MainCategoryListItem } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Categories', href: index() }],
    },
});

const props = defineProps<{
    categories: MainCategoryListItem[];
    canCreate: boolean;
}>();

const sections: { type: CategoryType; title: string }[] = [
    { type: 'expense', title: 'Expenses' },
    { type: 'income', title: 'Income' },
];

const categoriesOfType = computed(
    () => (type: CategoryType) =>
        props.categories.filter((category) => category.type === type),
);
</script>

<template>
    <Head title="Categories" />

    <div class="max-w-3xl space-y-8 px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Categories"
                description="Sort income and spending; subcategories are listed under their main category. Archived categories stay in your history but are no longer offered for new entries."
            />
            <Button v-if="canCreate" as-child>
                <Link :href="create()">New category</Link>
            </Button>
        </div>

        <section
            v-for="section in sections"
            :key="section.type"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">{{ section.title }}</h2>

            <p
                v-if="categoriesOfType(section.type).length === 0"
                class="rounded-lg border border-dashed px-4 py-6 text-center text-sm text-muted-foreground"
            >
                No {{ section.title.toLowerCase() }} categories yet.
            </p>

            <ul v-else class="divide-y rounded-lg border">
                <li
                    v-for="category in categoriesOfType(section.type)"
                    :key="category.id"
                >
                    <div
                        class="flex items-center justify-between gap-4 px-4 py-3"
                    >
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="truncate text-sm font-medium">{{
                                category.name
                            }}</span>
                            <Badge v-if="category.archived" variant="secondary"
                                >Archived</Badge
                            >
                        </div>
                        <div class="flex shrink-0 items-center gap-1">
                            <Button variant="ghost" size="sm" as-child>
                                <Link :href="edit(category.id)">Edit</Link>
                            </Button>
                            <ArchiveCategoryButton
                                v-if="category.can_update"
                                :category="category"
                            />
                            <DeleteCategoryButton
                                v-if="category.can_delete"
                                :category="category"
                            />
                        </div>
                    </div>

                    <ul
                        v-if="category.children.length > 0"
                        class="border-t bg-muted/30"
                    >
                        <li
                            v-for="child in category.children"
                            :key="child.id"
                            class="flex items-center justify-between gap-4 py-2 pr-4 pl-10"
                        >
                            <div class="flex min-w-0 items-center gap-2">
                                <span class="truncate text-sm">{{
                                    child.name
                                }}</span>
                                <Badge v-if="child.archived" variant="secondary"
                                    >Archived</Badge
                                >
                            </div>
                            <div class="flex shrink-0 items-center gap-1">
                                <Button variant="ghost" size="sm" as-child>
                                    <Link :href="edit(child.id)">Edit</Link>
                                </Button>
                                <ArchiveCategoryButton
                                    v-if="
                                        child.can_update && !category.archived
                                    "
                                    :category="child"
                                />
                                <DeleteCategoryButton
                                    v-if="child.can_delete"
                                    :category="child"
                                />
                            </div>
                        </li>
                    </ul>
                </li>
            </ul>
        </section>
    </div>
</template>
