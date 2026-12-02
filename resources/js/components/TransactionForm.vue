<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { centsToInput, formatMoney, parseMoneyToCents } from '@/lib/money';
import { index } from '@/routes/transactions';
import type {
    EditableTransaction,
    MemberOption,
    TransactionCategoryOption,
} from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

const props = defineProps<{
    form: RouteFormDefinition<'post'>;
    members: MemberOption[];
    categories: TransactionCategoryOption[];
    currency: string;
    submitLabel: string;
    transaction?: EditableTransaction;
    defaults?: { user_id: number; date: string };
}>();

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const categoryId = ref<string>(props.transaction?.category_id.toString() ?? '');
const amountInput = ref<string>(
    props.transaction ? centsToInput(props.transaction.amount) : '',
);
const isRefund = ref<boolean>(props.transaction?.is_refund ?? false);

const amountInCents = computed(() => parseMoneyToCents(amountInput.value));

const categoryGroups = computed(() => [
    {
        label: 'Expenses',
        options: props.categories.filter((c) => c.type === 'expense'),
    },
    {
        label: 'Income',
        options: props.categories.filter((c) => c.type === 'income'),
    },
]);

const selectedCategory = computed(() =>
    props.categories.find((c) => c.id.toString() === categoryId.value),
);

/** Preview of what will be stored: the category type and refund set the sign. */
const signedPreview = computed(() => {
    if (amountInCents.value === null || !selectedCategory.value) {
        return null;
    }

    const isMoneyIn =
        (selectedCategory.value.type === 'income') !== isRefund.value;

    return formatMoney(
        isMoneyIn ? amountInCents.value : -amountInCents.value,
        props.currency,
    );
});
</script>

<template>
    <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="date">Date</Label>
                <Input
                    id="date"
                    name="date"
                    type="date"
                    :default-value="transaction?.date ?? defaults?.date"
                    required
                />
                <InputError :message="errors.date" />
            </div>

            <div class="grid gap-2">
                <Label for="user_id">Member</Label>
                <select
                    id="user_id"
                    name="user_id"
                    :class="selectClass"
                    required
                >
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="member.id"
                        :selected="
                            member.id ===
                            (transaction?.user_id ?? defaults?.user_id)
                        "
                    >
                        {{ member.name }}
                    </option>
                </select>
                <p class="text-sm text-muted-foreground">Whose money it is</p>
                <InputError :message="errors.user_id" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="category_id">Category</Label>
            <select
                id="category_id"
                v-model="categoryId"
                name="category_id"
                :class="selectClass"
                required
            >
                <option value="" disabled>Choose a category</option>
                <optgroup
                    v-for="group in categoryGroups"
                    :key="group.label"
                    :label="group.label"
                >
                    <option
                        v-for="category in group.options"
                        :key="category.id"
                        :value="category.id.toString()"
                    >
                        {{
                            category.parent_name
                                ? `${category.parent_name} › ${category.name}`
                                : category.name
                        }}
                    </option>
                </optgroup>
            </select>
            <InputError :message="errors.category_id" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="amount-input">Amount ({{ currency }})</Label>
                <Input
                    id="amount-input"
                    v-model="amountInput"
                    inputmode="decimal"
                    autocomplete="off"
                    placeholder="0,00"
                    required
                />
                <input
                    type="hidden"
                    name="amount"
                    :value="amountInCents ?? ''"
                />
                <p
                    v-if="amountInput && amountInCents === null"
                    class="text-sm text-destructive"
                >
                    Enter a positive amount, e.g. 42,50
                </p>
                <InputError :message="errors.amount" />
            </div>

            <div class="grid content-start gap-2 sm:pt-7">
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="isRefund"
                        type="checkbox"
                        class="size-4 rounded border-input"
                    />
                    Refund (money back on an expense, or income paid back)
                </label>
                <input
                    type="hidden"
                    name="is_refund"
                    :value="isRefund ? 1 : 0"
                />
                <p v-if="signedPreview" class="text-sm text-muted-foreground">
                    Stored as {{ signedPreview }}
                </p>
                <InputError :message="errors.is_refund" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="description">Description</Label>
            <Input
                id="description"
                name="description"
                :default-value="transaction?.description ?? ''"
                maxlength="255"
                placeholder="Optional, e.g. Weekly shop"
            />
            <InputError :message="errors.description" />
        </div>

        <div class="flex items-center gap-4">
            <Button :disabled="processing" data-test="save-transaction-button">
                {{ submitLabel }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">Cancel</Link>
            </Button>
        </div>
    </Form>
</template>
