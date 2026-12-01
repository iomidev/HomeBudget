<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import DeleteTransferButton from '@/components/DeleteTransferButton.vue';
import Heading from '@/components/Heading.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { formatMoney } from '@/lib/money';
import { create, edit, index } from '@/routes/transfers';
import type {
    MemberOption,
    Paginated,
    TransferFilters,
    TransferListItem,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Transfers', href: index() }],
    },
});

const props = defineProps<{
    transfers: Paginated<TransferListItem>;
    filters: TransferFilters;
    members: MemberOption[];
    currency: string;
}>();

const fieldClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const form = reactive({
    month: props.filters.month,
    member: props.filters.member?.toString() ?? '',
});

/** Reload the list whenever a filter changes, keeping only the set ones. */
watch(form, () => {
    router.get(
        index({
            query: {
                month: form.month || undefined,
                member: form.member || undefined,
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
    <Head title="Transfers" />

    <div class="max-w-4xl space-y-6 px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Transfers"
                description="Money moved between members of your household; never counted as income or spending"
            />
            <Button as-child>
                <Link :href="create()">New transfer</Link>
            </Button>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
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
                        {{ member.name }} (sent or received)
                    </option>
                </select>
            </div>
        </div>

        <p
            v-if="transfers.data.length === 0"
            class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
        >
            No transfers for these filters.
        </p>

        <div v-else class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Date</th>
                        <th class="px-4 py-2 font-medium">From → To</th>
                        <th class="px-4 py-2 font-medium">Description</th>
                        <th class="px-4 py-2 text-right font-medium">Amount</th>
                        <th class="px-4 py-2">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr v-for="transfer in transfers.data" :key="transfer.id">
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ formatDate(transfer.date) }}
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ transfer.sender }} → {{ transfer.receiver }}
                        </td>
                        <td class="px-4 py-2">
                            {{ transfer.description ?? '—' }}
                        </td>
                        <td
                            class="px-4 py-2 text-right font-medium whitespace-nowrap tabular-nums"
                        >
                            {{ formatMoney(transfer.amount, currency) }}
                        </td>
                        <td class="px-2 py-1">
                            <div class="flex items-center justify-end gap-1">
                                <Button variant="ghost" size="sm" as-child>
                                    <Link :href="edit(transfer.id)">Edit</Link>
                                </Button>
                                <DeleteTransferButton :transfer="transfer" />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="transfers.total > 0"
            class="flex flex-wrap items-center justify-between gap-4"
        >
            <p class="text-sm text-muted-foreground">
                {{ transfers.from }}–{{ transfers.to }} of
                {{ transfers.total }}
            </p>
            <PaginationLinks :links="transfers.links" />
        </div>
    </div>
</template>
