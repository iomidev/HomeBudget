<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import BudgetController from '@/actions/App/Http/Controllers/BudgetController';
import BudgetCell from '@/components/BudgetCell.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { index, report } from '@/routes/budgets';
import { index as categoriesIndex } from '@/routes/categories';
import type { BudgetRow } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Budgets', href: index() }],
    },
});

const props = defineProps<{
    month: string;
    previousMonth: string;
    rows: BudgetRow[];
    canCopyFromPreviousMonth: boolean;
    currency: string;
}>();

const fieldClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const selectedMonth = ref(props.month);

watch(selectedMonth, (month) => {
    if (month) {
        router.get(
            index({ query: { month } }).url,
            {},
            { preserveScroll: true },
        );
    }
});

const monthName = (month: string): string =>
    new Intl.DateTimeFormat(undefined, {
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${month}-01T00:00:00`));

const previousMonthName = computed(() => monthName(props.previousMonth));
</script>

<template>
    <Head title="Budgets" />

    <div class="max-w-3xl space-y-6 px-4 py-6">
        <Heading
            title="Budgets"
            description="How much your household plans to spend per expense category each month. Changes save when you leave a field; empty it to remove a budget."
        />

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="grid gap-2 sm:w-56">
                <Label for="budget-month">Month</Label>
                <input
                    id="budget-month"
                    v-model="selectedMonth"
                    type="month"
                    required
                    :class="fieldClass"
                />
            </div>

            <Button v-if="canCopyFromPreviousMonth" variant="outline" as-child>
                <Link
                    :href="BudgetController.copy()"
                    :data="{ month }"
                    as="button"
                    preserve-scroll
                    data-test="copy-budgets-button"
                    >Copy from {{ previousMonthName }}</Link
                >
            </Button>
        </div>

        <p
            v-if="rows.length === 0"
            class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
        >
            There are no active expense categories yet.
            <Link :href="categoriesIndex()" class="underline">Add one</Link>
            to set a budget.
        </p>

        <div v-else class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Category</th>
                        <th class="w-48 px-4 py-2 text-right font-medium">
                            Budget ({{ currency }})
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="row in rows" :key="row.id">
                        <td
                            class="px-4 py-2"
                            :class="row.parent_name ? 'pl-10' : 'font-medium'"
                        >
                            <label :for="`budget-${row.id}`">{{
                                row.name
                            }}</label>
                        </td>
                        <td class="px-4 py-2">
                            <BudgetCell :row="row" :month="month" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
