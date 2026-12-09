<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { reactive, watch } from 'vue';
import DeleteAppointmentButton from '@/components/DeleteAppointmentButton.vue';
import Heading from '@/components/Heading.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    formatAppointmentDate,
    formatAppointmentTime,
} from '@/lib/appointments';
import { create, edit, index } from '@/routes/appointments';
import type {
    AppointmentFilters,
    AppointmentListItem,
    MemberOption,
    Paginated,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Appointments', href: index() }],
    },
});

const props = defineProps<{
    appointments: Paginated<AppointmentListItem>;
    filters: AppointmentFilters;
    members: MemberOption[];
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
</script>

<template>
    <Head title="Appointments" />

    <div class="max-w-4xl space-y-6 px-4 py-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading
                title="Appointments"
                description="Everyone's appointments in your household; you can change only your own"
            />
            <Button as-child>
                <Link :href="create()">New appointment</Link>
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
                        {{ member.name }}
                    </option>
                </select>
            </div>
        </div>

        <p
            v-if="appointments.data.length === 0"
            class="rounded-lg border border-dashed px-4 py-10 text-center text-sm text-muted-foreground"
        >
            No appointments for these filters.
        </p>

        <div v-else class="overflow-x-auto rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left text-muted-foreground">
                    <tr>
                        <th class="px-4 py-2 font-medium">Date</th>
                        <th class="px-4 py-2 font-medium">Time</th>
                        <th class="px-4 py-2 font-medium">Appointment</th>
                        <th class="px-4 py-2 font-medium">Member</th>
                        <th class="px-4 py-2">
                            <span class="sr-only">Actions</span>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <tr
                        v-for="appointment in appointments.data"
                        :key="appointment.id"
                    >
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ formatAppointmentDate(appointment.date) }}
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap tabular-nums">
                            {{ formatAppointmentTime(appointment) }}
                        </td>
                        <td class="px-4 py-2">
                            <div class="font-medium">
                                {{ appointment.title }}
                            </div>
                            <div
                                v-if="appointment.location"
                                class="text-muted-foreground"
                            >
                                {{ appointment.location }}
                            </div>
                            <div
                                v-if="appointment.notes"
                                class="whitespace-pre-line text-muted-foreground"
                            >
                                {{ appointment.notes }}
                            </div>
                        </td>
                        <td class="px-4 py-2 whitespace-nowrap">
                            {{ appointment.member }}
                        </td>
                        <td class="px-2 py-1">
                            <div class="flex items-center justify-end gap-1">
                                <Button
                                    v-if="appointment.can_update"
                                    variant="ghost"
                                    size="sm"
                                    as-child
                                >
                                    <Link :href="edit(appointment.id)"
                                        >Edit</Link
                                    >
                                </Button>
                                <DeleteAppointmentButton
                                    v-if="appointment.can_delete"
                                    :appointment="appointment"
                                />
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div
            v-if="appointments.total > 0"
            class="flex flex-wrap items-center justify-between gap-4"
        >
            <p class="text-sm text-muted-foreground">
                {{ appointments.from }}–{{ appointments.to }} of
                {{ appointments.total }}
            </p>
            <PaginationLinks :links="appointments.links" />
        </div>
    </div>
</template>
