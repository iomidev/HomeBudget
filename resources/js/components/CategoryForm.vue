<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/categories';
import type {
    CategoryType,
    EditableCategory,
    ParentCategoryOption,
} from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

const props = defineProps<{
    form: RouteFormDefinition<'post'>;
    parents: ParentCategoryOption[];
    category?: EditableCategory;
    submitLabel: string;
}>();

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:cursor-not-allowed disabled:opacity-50 md:text-sm dark:bg-input/30';

const type = ref<CategoryType>(props.category?.type ?? 'expense');
const parentId = ref<string>(props.category?.parent_id?.toString() ?? '');

/** A category with subcategories keeps its type and stays a main category. */
const isLocked = computed(() => props.category?.has_children === true);

/** Only main categories of the chosen type can be the parent. */
const parentsOfType = computed(() =>
    props.parents.filter((parent) => parent.type === type.value),
);

watch(type, () => {
    if (!parentsOfType.value.some((p) => p.id.toString() === parentId.value)) {
        parentId.value = '';
    }
});
</script>

<template>
    <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
        <div class="grid gap-2">
            <Label for="name">Name</Label>
            <Input
                id="name"
                name="name"
                class="mt-1 block w-full"
                :default-value="category?.name"
                required
                maxlength="255"
                placeholder="e.g. Groceries"
            />
            <InputError class="mt-2" :message="errors.name" />
        </div>

        <div class="grid gap-2">
            <Label for="type">Type</Label>
            <select
                id="type"
                v-model="type"
                :class="selectClass"
                :disabled="isLocked"
            >
                <option value="expense">Expense</option>
                <option value="income">Income</option>
            </select>
            <input type="hidden" name="type" :value="type" />
            <p v-if="isLocked" class="text-sm text-muted-foreground">
                This category has subcategories, so its type cannot change.
            </p>
            <InputError class="mt-2" :message="errors.type" />
        </div>

        <div v-if="!isLocked" class="grid gap-2">
            <Label for="parent_id">Main category</Label>
            <select
                id="parent_id"
                v-model="parentId"
                name="parent_id"
                :class="selectClass"
            >
                <option value="">None (this is a main category)</option>
                <option
                    v-for="parent in parentsOfType"
                    :key="parent.id"
                    :value="parent.id.toString()"
                >
                    {{ parent.name }}
                </option>
            </select>
            <InputError class="mt-2" :message="errors.parent_id" />
        </div>

        <div class="flex items-center gap-4">
            <Button :disabled="processing" data-test="save-category-button">
                {{ submitLabel }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">Cancel</Link>
            </Button>
        </div>
    </Form>
</template>
