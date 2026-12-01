<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TransferController from '@/actions/App/Http/Controllers/TransferController';
import Heading from '@/components/Heading.vue';
import TransferForm from '@/components/TransferForm.vue';
import { create, index } from '@/routes/transfers';
import type { MemberOption, TransferDefaults } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Transfers', href: index() },
            { title: 'New transfer', href: create() },
        ],
    },
});

defineProps<{
    members: MemberOption[];
    currency: string;
    defaults: TransferDefaults;
}>();
</script>

<template>
    <Head title="New transfer" />

    <div class="max-w-2xl space-y-6 px-4 py-6">
        <Heading
            title="New transfer"
            description="Money one member gave another; it never counts as income or spending"
        />

        <TransferForm
            :form="TransferController.store.form()"
            :members="members"
            :currency="currency"
            :defaults="defaults"
            submit-label="Record transfer"
        />
    </div>
</template>
