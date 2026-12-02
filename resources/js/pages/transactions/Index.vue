<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Flag } from '@lucide/vue';
import { reactive, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import TransactionRowActions from '@/components/TransactionRowActions.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatMoney } from '@/lib/money';
import { create, index } from '@/routes/transactions';
import type {
    CategoryFilterOption,
    MemberOption,
    Paginated,
    TransactionFilters,
    TransactionListItem,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Transactions', href: index() }],
    },
});

const props = defineProps<{
    transactions: Paginated<TransactionListItem>;
    filters: TransactionFilters;
    members: MemberOption[];
    categories: CategoryFilterOption[];
    currency: string;
}>();

const fieldClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const form = reactive({
    month: props.filters.month,
    member: props.filters.member?.toString() ?? '',
    category: props.filters.category?.toString() ?? '',
});

/** Reload the list whenever a filter changes, keeping only the set ones. */
watch(form, () => {
    router.get(
        index({
            query: {
                month: form.month || undefined,
                member: form.member || undefined,
                category: form.category || undefined,
            },
        }).url,
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
});

const dateFormatter = new Intl.DateTimeFormat(undefined, {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
});

function formatDate(date: string): string {
    return dateFormatter.format(new Date(`${date}T00:00:00`));
}
</script>

<template>
    <Head title="Transactions" />

    <div class="max-w-5xl space-y-6 px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Transactions"
                description="Income and spending of your household, newest first"
            />
            <Button as-child>
                <Link :href="create()">New transaction</Link>
            </Button>
        </div>

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="grid gap-2">
                <Label for="filter-month">Month</Label>
                <input
                    id="filter-month"
                    v-model="form.month"
                    type="month"
                    required
                    :class="fieldClass"
                />
            </div>
            <div class="grid gap-2">
                <Label for="filter-member">Member</Label>
                <select
                    id="filter-member"
                    v-model="form.member"
                    :class="fieldClass"
                >
                    <option value="">Everyone</option>
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="member.id.toString()"
                    >
                        {{ member.name }}
                    </option>
                </select>
            </div>
            <div class="grid gap-2">
                <Label for="filter-category">Category</Label>
                <select
                    id="filter-category"
                    v-model="form.category"
                    :class="fieldClass"
                >
                    <option value="">All categories</option>
                    <template v-for="category in categories" :key="category.id">
                        <option :value="category.id.toString()">
                            {{ category.name }}
                        </option>
                        <option
                            v-for="child in category.children"
                            :key="child.id"
                            :value="child.id.toString()"
                        >
                            &nbsp;&nbsp;{{ category.name }} › {{ child.name }}
                        </option>
                    </template>
                </select>
            </div>
        </div>

        <p
            v-if="transactions.data.length === 0"
            class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
        >
            No transactions for these filters.
        </p>

        <div v-else class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Date</th>
                        <th class="px-4 py-2 font-medium">Description</th>
                        <th class="px-4 py-2 font-medium">Category</th>
                        <th class="px-4 py-2 font-medium">Member</th>
                        <th class="px-4 py-2 text-right font-medium">Amount</th>
                        <th class="px-4 py-2">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr
                        v-for="transaction in transactions.data"
                        :key="transaction.id"
                    >
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ formatDate(transaction.date) }}
                        </td>
                        <td class="px-4 py-2">
                            <span class="inline-flex items-center gap-1.5">
                                <Flag
                                    v-if="transaction.flagged"
                                    class="size-3.5 shrink-0 fill-amber-500 text-amber-500"
                                    aria-label="Flagged"
                                />
                                {{ transaction.description ?? '—' }}
                            </span>
                        </td>
                        <td class="px-4 py-2">
                            <span
                                v-if="transaction.parent_category"
                                class="text-muted-foreground"
                                >{{ transaction.parent_category }} ›
                            </span>
                            {{ transaction.category }}
                        </td>
                        <td class="px-4 py-2">{{ transaction.member }}</td>
                        <td
                            class="px-4 py-2 text-right font-medium whitespace-nowrap tabular-nums"
                            :class="
                                transaction.amount < 0
                                    ? 'text-foreground'
                                    : 'text-green-600 dark:text-green-400'
                            "
                        >
                            {{ formatMoney(transaction.amount, currency) }}
                        </td>
                        <td class="px-2 py-1">
                            <TransactionRowActions :transaction="transaction" />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="transactions.total > 0"
            class="flex flex-wrap items-center justify-between gap-4"
        >
            <p class="text-sm text-muted-foreground">
                {{ transactions.from }}–{{ transactions.to }} of
                {{ transactions.total }}
            </p>
            <PaginationLinks :links="transactions.links" />
        </div>
    </div>
</template>
