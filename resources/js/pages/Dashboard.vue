<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import BudgetProgress from '@/components/BudgetProgress.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    formatAppointmentDate,
    formatAppointmentTime,
} from '@/lib/appointments';
import { formatMoney } from '@/lib/money';
import { dashboard } from '@/routes';
import { index as appointmentsIndex } from '@/routes/appointments';
import { report } from '@/routes/budgets';
import { create as createTransaction } from '@/routes/transactions';
import type {
    DashboardBudget,
    MonthSummary,
    UpcomingAppointment,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const props = defineProps<{
    month: string;
    currency?: string;
    summary: MonthSummary | null;
    budget: DashboardBudget | null;
    appointments: UpcomingAppointment[];
}>();

const monthName = computed(() =>
    new Intl.DateTimeFormat(undefined, {
        month: 'long',
        year: 'numeric',
    }).format(new Date(`${props.month}-01T00:00:00`)),
);

const money = (cents: number): string =>
    formatMoney(cents, props.currency ?? 'EUR');
</script>

<template>
    <Head title="Dashboard" />

    <div class="max-w-5xl space-y-6 px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                :title="monthName"
                description="Your household's income, spending and budgets this month"
            />
            <Button v-if="summary" as-child>
                <Link :href="createTransaction()">New transaction</Link>
            </Button>
        </div>

        <p
            v-if="!summary || !budget"
            class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
        >
            You are not a member of a household, so there is nothing to show.
        </p>

        <template v-else>
            <dl class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg border p-4">
                    <dt class="text-sm text-muted-foreground">Income</dt>
                    <dd
                        class="mt-1 text-2xl font-semibold text-green-600 tabular-nums dark:text-green-400"
                    >
                        {{ money(summary.income) }}
                    </dd>
                </div>
                <div class="rounded-lg border p-4">
                    <dt class="text-sm text-muted-foreground">Spending</dt>
                    <dd class="mt-1 text-2xl font-semibold tabular-nums">
                        {{ money(summary.spending) }}
                    </dd>
                </div>
                <div class="rounded-lg border p-4">
                    <dt class="text-sm text-muted-foreground">
                        Income − spending
                    </dt>
                    <dd
                        class="mt-1 text-2xl font-semibold tabular-nums"
                        :class="
                            summary.net < 0
                                ? 'text-red-600 dark:text-red-400'
                                : ''
                        "
                    >
                        {{ money(summary.net) }}
                    </dd>
                </div>
            </dl>

            <div class="grid gap-6 lg:grid-cols-2">
                <section class="space-y-3 rounded-lg border p-4">
                    <h2 class="font-medium">Per member</h2>
                    <table class="w-full text-sm">
                        <thead class="text-left text-muted-foreground">
                            <tr>
                                <th class="py-1 font-medium">Member</th>
                                <th class="py-1 text-right font-medium">
                                    Income
                                </th>
                                <th class="py-1 text-right font-medium">
                                    Spending
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr
                                v-for="member in summary.members"
                                :key="member.id"
                            >
                                <td class="py-2">{{ member.name }}</td>
                                <td class="py-2 text-right tabular-nums">
                                    {{ money(member.income) }}
                                </td>
                                <td class="py-2 text-right tabular-nums">
                                    {{ money(member.spending) }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    <p class="text-xs text-muted-foreground">
                        By whose money it is. Transfers between members are not
                        included.
                    </p>
                </section>

                <section class="space-y-4 rounded-lg border p-4">
                    <div class="flex items-center justify-between gap-4">
                        <h2 class="font-medium">Budget</h2>
                        <Link
                            :href="report()"
                            class="text-sm text-muted-foreground underline underline-offset-4 hover:text-foreground"
                            >Budget vs actual</Link
                        >
                    </div>

                    <p
                        v-if="budget.totals.budgeted === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No budgets set for this month.
                    </p>
                    <BudgetProgress
                        v-else
                        :budget="budget.totals.budgeted"
                        :spent="budget.totals.spent"
                        :currency="currency ?? 'EUR'"
                    />

                    <div v-if="budget.over_budget.length > 0" class="space-y-2">
                        <h3
                            class="text-sm font-medium text-red-600 dark:text-red-400"
                        >
                            Over budget
                        </h3>
                        <ul class="space-y-1 text-sm">
                            <li
                                v-for="category in budget.over_budget"
                                :key="category.id"
                                class="flex justify-between gap-4"
                            >
                                <span>{{ category.name }}</span>
                                <span class="tabular-nums"
                                    >{{ money(category.over) }} over</span
                                >
                            </li>
                        </ul>
                    </div>
                    <p
                        v-else-if="budget.totals.budgeted > 0"
                        class="text-sm text-muted-foreground"
                    >
                        Every category is within its budget.
                    </p>
                </section>
            </div>

            <section class="space-y-3 rounded-lg border p-4">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="font-medium">Upcoming appointments</h2>
                    <Link
                        :href="appointmentsIndex()"
                        class="text-sm text-muted-foreground underline underline-offset-4 hover:text-foreground"
                        >All appointments</Link
                    >
                </div>

                <p
                    v-if="appointments.length === 0"
                    class="text-sm text-muted-foreground"
                >
                    No appointments today or in the next 7 days.
                </p>
                <ul v-else class="divide-y text-sm">
                    <li
                        v-for="appointment in appointments"
                        :key="appointment.id"
                        class="flex flex-wrap justify-between gap-x-4 gap-y-1 py-2"
                    >
                        <span>
                            <span class="font-medium">{{
                                appointment.title
                            }}</span>
                            <span class="text-muted-foreground">
                                · {{ appointment.member }}</span
                            >
                        </span>
                        <span class="text-muted-foreground tabular-nums">
                            {{ formatAppointmentDate(appointment.date) }},
                            {{ formatAppointmentTime(appointment) }}
                        </span>
                    </li>
                </ul>
            </section>
        </template>
    </div>
</template>
