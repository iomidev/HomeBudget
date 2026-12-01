<script setup lang="ts">
import { computed } from 'vue';
import { formatMoney } from '@/lib/money';

const props = defineProps<{
    budget: number | null;
    spent: number;
    currency: string;
}>();

/** Share of the budget spent, in percent; null without a budget. */
const percent = computed(() =>
    props.budget ? Math.round((props.spent / props.budget) * 100) : null,
);

const barClass = computed(() => {
    if (percent.value === null) {
        return '';
    }

    if (percent.value > 100) {
        return 'bg-red-500';
    }

    return percent.value >= 80 ? 'bg-amber-500' : 'bg-green-500';
});

const remaining = computed(() =>
    props.budget === null ? null : props.budget - props.spent,
);
</script>

<template>
    <div class="grid gap-1.5">
        <div
            class="flex flex-wrap items-baseline justify-between gap-x-4 text-sm tabular-nums"
        >
            <span>
                {{ formatMoney(spent, currency) }}
                <span v-if="budget !== null" class="text-muted-foreground">
                    of {{ formatMoney(budget, currency) }}
                </span>
                <span v-else class="text-muted-foreground"
                    >spent, no budget</span
                >
            </span>
            <span
                v-if="remaining !== null"
                :class="
                    remaining < 0
                        ? 'font-medium text-red-600 dark:text-red-400'
                        : 'text-muted-foreground'
                "
            >
                {{
                    remaining < 0
                        ? `${formatMoney(-remaining, currency)} over`
                        : `${formatMoney(remaining, currency)} left`
                }}
            </span>
        </div>
        <div
            v-if="percent !== null"
            class="h-2 overflow-hidden rounded-full bg-muted"
            role="progressbar"
            :aria-valuenow="percent"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-label="`${percent}% of the budget spent`"
        >
            <div
                class="h-full rounded-full transition-[width]"
                :class="barClass"
                :style="{ width: `${Math.min(Math.max(percent, 0), 100)}%` }"
            />
        </div>
    </div>
</template>
