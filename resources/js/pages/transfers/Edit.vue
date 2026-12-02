<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TransferController from '@/actions/App/Http/Controllers/TransferController';
import Heading from '@/components/Heading.vue';
import TransferForm from '@/components/TransferForm.vue';
import { index } from '@/routes/transfers';
import type { EditableTransfer, MemberOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Transfers', href: index() }],
    },
});

defineProps<{
    transfer: EditableTransfer;
    members: MemberOption[];
    currency: string;
}>();
</script>

<template>
    <Head title="Edit transfer" />

    <div class="max-w-2xl space-y-6 px-4 py-6">
        <Heading
            title="Edit transfer"
            description="Change who sent or received the money, the amount, date or description"
        />

        <TransferForm
            :form="TransferController.update.form(transfer.id)"
            :members="members"
            :currency="currency"
            :transfer="transfer"
            submit-label="Save"
        />
    </div>
</template>
