<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed, useTemplateRef } from 'vue';
import HouseholdController from '@/actions/App/Http/Controllers/Settings/HouseholdController';
import HouseholdMemberController from '@/actions/App/Http/Controllers/Settings/HouseholdMemberController';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Badge } from '@/components/ui/badge';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/household';
import type { Household, HouseholdMember } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Household settings',
                href: edit(),
            },
        ],
    },
});

const props = defineProps<{
    household: Household;
    members: HouseholdMember[];
    canUpdate: boolean;
    canManageMembers: boolean;
    canDelete: boolean;
}>();

const deletePasswordInput = useTemplateRef('deletePasswordInput');

const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);

const isOwner = (member: HouseholdMember): boolean =>
    member.id === props.household.user_id;
</script>

<template>
    <Head title="Household settings" />

    <h1 class="sr-only">Household settings</h1>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Household"
            description="The household whose budget you share. Only the owner can rename it."
        />

        <Form
            v-if="canUpdate"
            v-bind="HouseholdController.update.form()"
            class="space-y-6"
            v-slot="{ errors, processing }"
        >
            <div class="grid gap-2">
                <Label for="name">Name</Label>
                <Input
                    id="name"
                    class="mt-1 block w-full"
                    name="name"
                    :default-value="household.name"
                    required
                    maxlength="255"
                    placeholder="Household name"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="flex items-center gap-4">
                <Button
                    :disabled="processing"
                    data-test="update-household-button"
                    >Save</Button
                >
            </div>
        </Form>

        <dl class="grid grid-cols-[auto_1fr] gap-x-6 gap-y-2 text-sm">
            <template v-if="!canUpdate">
                <dt class="text-muted-foreground">Name</dt>
                <dd class="font-medium">{{ household.name }}</dd>
            </template>
            <dt class="text-muted-foreground">Currency</dt>
            <dd class="font-medium">{{ household.currency }}</dd>
        </dl>
    </div>

    <div class="space-y-6">
        <Heading
            variant="small"
            title="Members"
            description="Everyone who sees this household's data"
        />

        <ul class="divide-y rounded-lg border">
            <li
                v-for="member in members"
                :key="member.id"
                class="flex items-center justify-between gap-4 px-4 py-3"
            >
                <div class="min-w-0">
                    <p class="truncate text-sm font-medium">
                        {{ member.name }}
                        <span
                            v-if="member.id === currentUserId"
                            class="text-muted-foreground"
                        >
                            (you)
                        </span>
                    </p>
                    <p class="truncate text-sm text-muted-foreground">
                        {{ member.email }}
                    </p>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Badge :variant="isOwner(member) ? 'default' : 'secondary'">
                        {{ isOwner(member) ? 'Owner' : 'Member' }}
                    </Badge>

                    <Dialog v-if="canManageMembers && !isOwner(member)">
                        <DialogTrigger as-child>
                            <Button
                                variant="ghost"
                                size="sm"
                                class="text-destructive"
                                data-test="remove-member-button"
                                >Remove</Button
                            >
                        </DialogTrigger>
                        <DialogContent>
                            <Form
                                v-bind="
                                    HouseholdMemberController.destroy.form(
                                        member.id,
                                    )
                                "
                                :options="{ preserveScroll: true }"
                                class="space-y-6"
                                v-slot="{ processing }"
                            >
                                <DialogHeader class="space-y-3">
                                    <DialogTitle
                                        >Remove {{ member.name }}?</DialogTitle
                                    >
                                    <DialogDescription>
                                        Their account, all transactions assigned
                                        to them and all transfers they sent or
                                        received are deleted, and they can no
                                        longer log in. This cannot be undone.
                                    </DialogDescription>
                                </DialogHeader>

                                <DialogFooter class="gap-2">
                                    <DialogClose as-child>
                                        <Button variant="secondary"
                                            >Cancel</Button
                                        >
                                    </DialogClose>

                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        :disabled="processing"
                                        data-test="confirm-remove-member-button"
                                    >
                                        Remove member
                                    </Button>
                                </DialogFooter>
                            </Form>
                        </DialogContent>
                    </Dialog>
                </div>
            </li>
        </ul>

        <Form
            v-if="canManageMembers"
            v-bind="HouseholdMemberController.store.form()"
            class="space-y-6"
            reset-on-success
            v-slot="{ errors, processing }"
        >
            <Heading
                variant="small"
                title="Add a member"
                description="They get an email with a link to set their own password"
            />

            <div class="grid gap-2">
                <Label for="member-name">Name</Label>
                <Input
                    id="member-name"
                    class="mt-1 block w-full"
                    name="name"
                    required
                    maxlength="255"
                    autocomplete="off"
                    placeholder="Full name"
                />
                <InputError class="mt-2" :message="errors.name" />
            </div>

            <div class="grid gap-2">
                <Label for="member-email">Email address</Label>
                <Input
                    id="member-email"
                    type="email"
                    class="mt-1 block w-full"
                    name="email"
                    required
                    maxlength="255"
                    autocomplete="off"
                    placeholder="Email address"
                />
                <InputError class="mt-2" :message="errors.email" />
            </div>

            <div class="flex items-center gap-4">
                <Button :disabled="processing" data-test="add-member-button"
                    >Add member</Button
                >
            </div>
        </Form>
    </div>

    <div v-if="canDelete" class="space-y-6">
        <Heading
            variant="small"
            title="Delete household"
            description="Delete the household, all of its data and its members' accounts"
        />
        <div
            class="space-y-4 rounded-lg border border-red-100 bg-red-50 p-4 dark:border-red-200/10 dark:bg-red-700/10"
        >
            <div class="relative space-y-0.5 text-red-600 dark:text-red-100">
                <p class="font-medium">Warning</p>
                <p class="text-sm">
                    Every member's account is deleted too, including the
                    owner's. This cannot be undone.
                </p>
            </div>
            <Dialog>
                <DialogTrigger as-child>
                    <Button
                        variant="destructive"
                        data-test="delete-household-button"
                        >Delete household</Button
                    >
                </DialogTrigger>
                <DialogContent>
                    <Form
                        v-bind="HouseholdController.destroy.form(household.id)"
                        reset-on-success
                        @error="() => deletePasswordInput?.focus()"
                        :options="{ preserveScroll: true }"
                        class="space-y-6"
                        v-slot="{ errors, processing, reset, clearErrors }"
                    >
                        <DialogHeader class="space-y-3">
                            <DialogTitle
                                >Delete {{ household.name }}?</DialogTitle
                            >
                            <DialogDescription>
                                The household, all of its budget data and the
                                accounts of its {{ members.length }}
                                {{
                                    members.length === 1 ? 'member' : 'members'
                                }}
                                are permanently deleted. Enter your password to
                                confirm.
                            </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label
                                for="delete-household-password"
                                class="sr-only"
                                >Password</Label
                            >
                            <PasswordInput
                                id="delete-household-password"
                                name="password"
                                ref="deletePasswordInput"
                                placeholder="Password"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button
                                    variant="secondary"
                                    @click="
                                        () => {
                                            clearErrors();
                                            reset();
                                        }
                                    "
                                >
                                    Cancel
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                                data-test="confirm-delete-household-button"
                            >
                                Delete household
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </div>
</template>
