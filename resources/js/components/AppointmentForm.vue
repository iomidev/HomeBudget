<script setup lang="ts">
import { Form, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { index } from '@/routes/appointments';
import type { AppointmentDefaults, EditableAppointment } from '@/types';
import type { RouteFormDefinition } from '@/wayfinder';

const props = defineProps<{
    form: RouteFormDefinition<'post'>;
    submitLabel: string;
    appointment?: EditableAppointment;
    defaults?: AppointmentDefaults;
}>();

const fieldClass =
    'border-input w-full rounded-md border bg-transparent px-3 py-2 text-base shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 md:text-sm dark:bg-input/30';

const isAllDay = ref<boolean>(props.appointment?.all_day ?? false);
</script>

<template>
    <Form v-bind="form" class="space-y-6" v-slot="{ errors, processing }">
        <div class="grid gap-2">
            <Label for="title">Title</Label>
            <Input
                id="title"
                name="title"
                :default-value="appointment?.title ?? ''"
                maxlength="255"
                placeholder="e.g. Dentist"
                required
            />
            <InputError :message="errors.title" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="date">Date</Label>
                <Input
                    id="date"
                    name="date"
                    type="date"
                    :default-value="appointment?.date ?? defaults?.date"
                    required
                />
                <InputError :message="errors.date" />
            </div>

            <div class="grid content-start gap-2 sm:pt-7">
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="isAllDay"
                        type="checkbox"
                        class="size-4 rounded border-input"
                        data-test="all-day-checkbox"
                    />
                    All day
                </label>
                <input type="hidden" name="all_day" :value="isAllDay ? 1 : 0" />
                <InputError :message="errors.all_day" />
            </div>
        </div>

        <div v-if="!isAllDay" class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="start_time">Start</Label>
                <Input
                    id="start_time"
                    name="start_time"
                    type="time"
                    :default-value="appointment?.start_time ?? ''"
                    required
                />
                <InputError :message="errors.start_time" />
            </div>

            <div class="grid gap-2">
                <Label for="end_time">End</Label>
                <Input
                    id="end_time"
                    name="end_time"
                    type="time"
                    :default-value="appointment?.end_time ?? ''"
                />
                <InputError :message="errors.end_time" />
            </div>
        </div>

        <div class="grid gap-2">
            <Label for="location">Location</Label>
            <Input
                id="location"
                name="location"
                :default-value="appointment?.location ?? ''"
                maxlength="255"
                placeholder="Optional"
            />
            <InputError :message="errors.location" />
        </div>

        <div class="grid gap-2">
            <Label for="notes">Notes</Label>
            <textarea
                id="notes"
                name="notes"
                rows="3"
                maxlength="2000"
                placeholder="Optional"
                :class="fieldClass"
                :value="appointment?.notes ?? ''"
            />
            <InputError :message="errors.notes" />
        </div>

        <div class="flex items-center gap-4">
            <Button :disabled="processing" data-test="save-appointment-button">
                {{ submitLabel }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">Cancel</Link>
            </Button>
        </div>
    </Form>
</template>
