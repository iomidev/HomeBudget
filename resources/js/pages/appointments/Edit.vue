<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppointmentController from '@/actions/App/Http/Controllers/AppointmentController';
import AppointmentForm from '@/components/AppointmentForm.vue';
import Heading from '@/components/Heading.vue';
import { index } from '@/routes/appointments';
import type { EditableAppointment } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Appointments', href: index() }],
    },
});

defineProps<{
    appointment: EditableAppointment;
}>();
</script>

<template>
    <Head title="Edit appointment" />

    <div class="max-w-2xl space-y-6 px-4 py-6">
        <Heading
            title="Edit appointment"
            description="Change the title, date, time, location or notes"
        />

        <AppointmentForm
            :form="AppointmentController.update.form(appointment.id)"
            :appointment="appointment"
            submit-label="Save"
        />
    </div>
</template>
