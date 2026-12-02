<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import Heading from '@/components/Heading.vue';
import TransactionForm from '@/components/TransactionForm.vue';
import { create, index } from '@/routes/transactions';
import type { MemberOption, TransactionCategoryOption } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Transactions', href: index() },
            { title: 'New transaction', href: create() },
        ],
    },
});

defineProps<{
    members: MemberOption[];
    categories: TransactionCategoryOption[];
    currency: string;
    defaults: { user_id: number; date: string };
}>();
</script>

<template>
    <Head title="New transaction" />

    <div class="max-w-2xl space-y-6 px-4 py-6">
        <Heading
            title="New transaction"
            description="Enter the amount as a positive number; the category decides whether it is income or spending"
        />

        <TransactionForm
            :form="TransactionController.store.form()"
            :members="members"
            :categories="categories"
            :currency="currency"
            :defaults="defaults"
            submit-label="Record transaction"
        />
    </div>
</template>
