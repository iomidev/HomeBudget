<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from '@lucide/vue';
import { ref, watch } from 'vue';
import BudgetProgress from '@/components/BudgetProgress.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { formatMoney } from '@/lib/money';
import { index as budgetsIndex, report } from '@/routes/budgets';
import type { BudgetReportMainLine, BudgetReportTotals } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Budget vs actual', href: report() }],
    },
});

const props = defineProps<{
    month: string;
    previousMonth: string;
    nextMonth: string;
    lines: BudgetReportMainLine[];
    totals: BudgetReportTotals;
    currency: string;
}>();

const selectedMonth = ref(props.month);

watch(
    () => props.month,
    (month) => (selectedMonth.value = month),
);

watch(selectedMonth, (month) => {
    if (month && month !== props.month) {
        router.get(
            report({ query: { month } }).url,
            {},
            { preserveScroll: true },
        );
    }
});
</script>

<template>
    <Head title="Budget vs actual" />

    <div class="max-w-3xl space-y-6 px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Budget vs actual"
                description="What your household planned and spent per expense category; subcategories count toward their main category"
            />
            <Button variant="outline" as-child>
                <Link :href="budgetsIndex({ query: { month } })"
                    >Edit budgets</Link
                >
            </Button>
        </div>

        <div class="flex items-center gap-2">
            <Button variant="outline" size="icon" as-child>
                <Link
                    :href="report({ query: { month: previousMonth } })"
                    aria-label="Previous month"
                    preserve-scroll
                >
                    <ChevronLeft class="size-4" />
                </Link>
            </Button>
            <input
                v-model="selectedMonth"
                type="month"
                required
                aria-label="Month"
                class="h-9 rounded-md border border-input bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30"
            />
            <Button variant="outline" size="icon" as-child>
                <Link
                    :href="report({ query: { month: nextMonth } })"
                    aria-label="Next month"
                    preserve-scroll
                >
                    <ChevronRight class="size-4" />
                </Link>
            </Button>
        </div>

        <dl class="grid gap-4 sm:grid-cols-3">
            <div class="rounded-lg border p-4">
                <dt class="text-sm text-muted-foreground">Budgeted</dt>
                <dd class="mt-1 text-xl font-semibold tabular-nums">
                    {{ formatMoney(totals.budgeted, currency) }}
                </dd>
            </div>
            <div class="rounded-lg border p-4">
                <dt class="text-sm text-muted-foreground">Spent</dt>
                <dd class="mt-1 text-xl font-semibold tabular-nums">
                    {{ formatMoney(totals.spent, currency) }}
                </dd>
            </div>
            <div class="rounded-lg border p-4">
                <dt class="text-sm text-muted-foreground">Remaining</dt>
                <dd
                    class="mt-1 text-xl font-semibold tabular-nums"
                    :class="
                        totals.remaining < 0
                            ? 'text-red-600 dark:text-red-400'
                            : ''
                    "
                >
                    {{ formatMoney(totals.remaining, currency) }}
                </dd>
            </div>
        </dl>

        <p
            v-if="lines.length === 0"
            class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
        >
            No expense categories for this month yet.
        </p>

        <ul v-else class="divide-y rounded-lg border">
            <li v-for="line in lines" :key="line.id" class="space-y-3 p-4">
                <div class="flex items-center gap-2">
                    <span class="font-medium">{{ line.name }}</span>
                    <Badge v-if="line.archived" variant="secondary"
                        >Archived</Badge
                    >
                </div>
                <BudgetProgress
                    :budget="line.budget"
                    :spent="line.spent_total"
                    :currency="currency"
                />

                <ul
                    v-if="line.children.length > 0"
                    class="space-y-3 border-l pl-4"
                >
                    <li
                        v-for="child in line.children"
                        :key="child.id"
                        class="space-y-1.5"
                    >
                        <div class="flex items-center gap-2 text-sm">
                            <span>{{ child.name }}</span>
                            <Badge v-if="child.archived" variant="secondary"
                                >Archived</Badge
                            >
                        </div>
                        <BudgetProgress
                            :budget="child.budget"
                            :spent="child.spent"
                            :currency="currency"
                        />
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</template>
