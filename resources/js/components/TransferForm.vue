<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { centsToInput, parseMoneyToCents } from '@/lib/money';
import { index } from '@/routes/transfers';
import type { EditableTransfer, MemberOption, TransferDefaults } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

const props = defineProps<{
    form: RouteFormDefinition<'post'>;
    members: MemberOption[];
    currency: string;
    submitLabel: string;
    transfer?: EditableTransfer;
    defaults?: TransferDefaults;
}>();

const selectClass =
    'border-input h-9 w-full rounded-md border bg-transparent px-3 py-1 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const fromUserId = ref<string>(
    (
        props.transfer?.from_user_id ??
        props.defaults?.from_user_id ??
        ''
    ).toString(),
);
const toUserId = ref<string>(
    (props.transfer?.to_user_id ?? props.defaults?.to_user_id ?? '').toString(),
);
const amountInput = ref<string>(
    props.transfer ? centsToInput(props.transfer.amount) : '',
);

const amountInCents = computed(() => parseMoneyToCents(amountInput.value));
const isSamePerson = computed(
    () => fromUserId.value !== '' && fromUserId.value === toUserId.value,
);
</script>

<template>
    <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
        <p
            v-if="members.length < 2"
            class="rounded-lg border border-dashed px-4 py-3 text-sm text-muted-foreground"
        >
            Transfers need at least two members in the household. Add a member
            in the household settings first.
        </p>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="from_user_id">From</Label>
                <select
                    id="from_user_id"
                    v-model="fromUserId"
                    name="from_user_id"
                    :class="selectClass"
                    required
                >
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="member.id.toString()"
                    >
                        {{ member.name }}
                    </option>
                </select>
                <InputError :message="errors.from_user_id" />
            </div>

            <div class="grid gap-2">
                <Label for="to_user_id">To</Label>
                <select
                    id="to_user_id"
                    v-model="toUserId"
                    name="to_user_id"
                    :class="selectClass"
                    required
                >
                    <option value="" disabled>Choose a member</option>
                    <option
                        v-for="member in members"
                        :key="member.id"
                        :value="member.id.toString()"
                    >
                        {{ member.name }}
                    </option>
                </select>
                <p v-if="isSamePerson" class="text-sm text-destructive">
                    Choose two different members.
                </p>
                <InputError :message="errors.to_user_id" />
            </div>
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
                    Enter a positive amount, e.g. 200,00
                </p>
                <InputError :message="errors.amount" />
            </div>

            <div class="grid gap-2">
                <Label for="date">Date</Label>
                <Input
                    id="date"
                    name="date"
                    type="date"
                    :default-value="transfer?.date ?? defaults?.date"
                    required
                />
                <InputError :message="errors.date" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="description">Description</Label>
            <Input
                id="description"
                name="description"
                :default-value="transfer?.description ?? ''"
                maxlength="255"
                placeholder="Optional, e.g. Rent share"
            />
            <InputError :message="errors.description" />
        </div>

        <div class="flex items-center gap-4">
            <Button
                :disabled="processing || isSamePerson"
                data-test="save-transfer-button"
            >
                {{ submitLabel }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">Cancel</Link>
            </Button>
        </div>
    </Form>
</template>
