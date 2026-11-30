<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import Heading from '@/components/Heading.vue';
import TransactionForm from '@/components/TransactionForm.vue';
import { index } from '@/routes/transactions';
import type {
    EditableTransaction,
    MemberOption,
    TransactionCategoryOption,
} from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Transactions', href: index() }],
    },
});

defineProps<{
    transaction: EditableTransaction;
    members: MemberOption[];
    categories: TransactionCategoryOption[];
    currency: string;
}>();
</script>

<template>
    <Head title="Edit transaction" />

    <div class="max-w-2xl space-y-6 px-4 py-6">
        <Heading
            title="Edit transaction"
            description="Change the member, category, date, amount or description"
        />

        <TransactionForm
            :form="TransactionController.update.form(transaction.id)"
            :members="members"
            :categories="categories"
            :currency="currency"
            :transaction="transaction"
            submit-label="Save"
        />
    </div>
</template>
