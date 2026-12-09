<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppointmentController from '@/actions/App/Http/Controllers/AppointmentController';
import AppointmentForm from '@/components/AppointmentForm.vue';
import Heading from '@/components/Heading.vue';
import { create, index } from '@/routes/appointments';
import type { AppointmentDefaults } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Appointments', href: index() },
            { title: 'New appointment', href: create() },
        ],
    },
});

defineProps<{
    defaults: AppointmentDefaults;
}>();
</script>

<template>
    <Head title="New appointment" />

    <div class="max-w-2xl space-y-6 px-4 py-6">
        <Heading
            title="New appointment"
            description="One of your own appointments; the other members of your household can see it"
        />

        <AppointmentForm
            :form="AppointmentController.store.form()"
            :defaults="defaults"
            submit-label="Add appointment"
        />
    </div>
</template>
