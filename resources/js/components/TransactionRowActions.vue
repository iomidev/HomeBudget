<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import TransactionController from '@/actions/App/Http/Controllers/TransactionController';
import TransactionFlagController from '@/actions/App/Http/Controllers/TransactionFlagController';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { edit } from '@/routes/transactions';
import type { TransactionListItem } from '@/types';

defineProps<{
    transaction: TransactionListItem;
}>();
</script>

<template>
    <div class="flex items-center justify-end gap-1">
        <Button variant="ghost" size="sm" as-child>
            <Link :href="edit(transaction.id)">Edit</Link>
        </Button>

        <Button variant="ghost" size="sm" as-child>
            <Link
                v-if="transaction.flagged"
                :href="TransactionFlagController.destroy(transaction.id)"
                as="button"
                preserve-scroll
                data-test="unflag-transaction-button"
                >Unflag</Link
            >
            <Link
                v-else
                :href="TransactionFlagController.store(transaction.id)"
                as="button"
                preserve-scroll
                data-test="flag-transaction-button"
                >Flag</Link
            >
        </Button>

        <Dialog v-if="transaction.can_delete">
            <DialogTrigger as-child>
                <Button
                    variant="ghost"
                    size="sm"
                    class="text-destructive"
                    data-test="delete-transaction-button"
                    >Delete</Button
                >
            </DialogTrigger>
            <DialogContent>
                <Form
                    v-bind="TransactionController.destroy.form(transaction.id)"
                    :options="{ preserveScroll: true }"
                    class="space-y-6"
                    v-slot="{ processing }"
                >
                    <DialogHeader class="space-y-3">
                        <DialogTitle>Delete this transaction?</DialogTitle>
                        <DialogDescription>
                            It is permanently removed. Flag a transaction to
                            protect it from being deleted.
                        </DialogDescription>
                    </DialogHeader>

                    <DialogFooter class="gap-2">
                        <DialogClose as-child>
                            <Button variant="secondary">Cancel</Button>
                        </DialogClose>
                        <Button
                            type="submit"
                            variant="destructive"
                            :disabled="processing"
                            data-test="confirm-delete-transaction-button"
                            >Delete transaction</Button
                        >
                    </DialogFooter>
                </Form>
            </DialogContent>
        </Dialog>
    </div>
</template>
