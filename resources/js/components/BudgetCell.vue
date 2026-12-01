<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import BudgetController from '@/actions/App/Http/Controllers/BudgetController';
import { Input } from '@/components/ui/input';
import { centsToInput, parseMoneyToCents } from '@/lib/money';
import type { BudgetRow } from '@/types';

const props = defineProps<{
    row: BudgetRow;
    month: string;
}>();

const toInput = (cents: number | null): string =>
    cents === null ? '' : centsToInput(cents);

const value = ref(toInput(props.row.amount));
const saving = ref(false);
const localError = ref<string | null>(null);

/** Keep the field in sync when the server sends new amounts (e.g. after copying). */
watch(
    () => props.row.amount,
    (amount) => {
        value.value = toInput(amount);
    },
);

const errorBag = computed(() => `budget-${props.row.id}`);
const page = usePage();
const serverError = computed(() => {
    const bag = page.props.errors?.[errorBag.value] as
        | Record<string, string>
        | undefined;

    return bag?.amount ?? bag?.category_id ?? null;
});

/** Save when the value changed: empty removes the budget. */
function save(): void {
    const trimmed = value.value.trim();
    const cents = trimmed === '' ? null : parseMoneyToCents(trimmed);

    if (trimmed !== '' && cents === null) {
        localError.value = 'Enter a positive amount, e.g. 400,00';

        return;
    }

    localError.value = null;

    if (cents === props.row.amount) {
        return;
    }

    router.visit(BudgetController.update(), {
        data: { category_id: props.row.id, month: props.month, amount: cents },
        errorBag: errorBag.value,
        preserveScroll: true,
        preserveState: true,
        onStart: () => (saving.value = true),
        onFinish: () => (saving.value = false),
    });
}
</script>

<template>
    <div class="grid gap-1">
        <Input
            :id="`budget-${row.id}`"
            v-model="value"
            inputmode="decimal"
            autocomplete="off"
            placeholder="No budget"
            class="text-right tabular-nums"
            :aria-invalid="localError || serverError ? true : undefined"
            :disabled="saving"
            @blur="save"
            @keydown.enter.prevent="save"
        />
        <p v-if="localError || serverError" class="text-sm text-destructive">
            {{ localError ?? serverError }}
        </p>
    </div>
</template>
