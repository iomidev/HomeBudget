<?php

use App\Enums\UserRole;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

describe('flag', function () {
    it('lets any member flag and unflag a transaction of the household', function () {
        $owner = User::factory()->create();
        $member = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
        $transaction = Transaction::factory()->for($owner)->create();

        $this->actingAs($member)
            ->from(route('transactions.index'))
            ->post(route('transactions.flag', $transaction))
            ->assertRedirect(route('transactions.index'));

        expect($transaction->fresh()->flagged_at)->not->toBeNull();

        $this->actingAs($member)->delete(route('transactions.unflag', $transaction));

        expect($transaction->fresh()->flagged_at)->toBeNull();
    });

    it('returns 403 for flagging and unflagging a transaction of another household', function () {
        $user = User::factory()->create();
        $unflagged = Transaction::factory()->create();
        $flagged = Transaction::factory()->create(['flagged_at' => now()]);

        $this->actingAs($user)->post(route('transactions.flag', $unflagged))->assertForbidden();
        $this->actingAs($user)->delete(route('transactions.unflag', $flagged))->assertForbidden();

        expect($unflagged->fresh()->flagged_at)->toBeNull()
            ->and($flagged->fresh()->flagged_at)->not->toBeNull();
    });

    it('shows the flag on the list and offers delete only for unflagged transactions', function () {
        $this->travelTo(now()->setDate(2026, 11, 15));
        $user = User::factory()->create();
        $flagged = Transaction::factory()->for($user)->create(['date' => '2026-11-10', 'flagged_at' => now()]);
        $unflagged = Transaction::factory()->for($user)->create(['date' => '2026-11-09']);

        $this->actingAs($user)
            ->get(route('transactions.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('transactions.data.0.id', $flagged->id)
                ->where('transactions.data.0.flagged', true)
                ->where('transactions.data.0.can_delete', false)
                ->where('transactions.data.1.id', $unflagged->id)
                ->where('transactions.data.1.flagged', false)
                ->where('transactions.data.1.can_delete', true));
    });
});

describe('delete', function () {
    it('lets a member delete an unflagged transaction', function () {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->for($user)->create();

        $this->actingAs($user)
            ->from(route('transactions.index'))
            ->delete(route('transactions.destroy', $transaction))
            ->assertRedirect(route('transactions.index'));

        $this->assertModelMissing($transaction);
    });

    it('returns 403 for deleting a flagged transaction, and allows it again after unflagging', function () {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->for($user)->create(['flagged_at' => now()]);

        $this->actingAs($user)->delete(route('transactions.destroy', $transaction))->assertForbidden();
        $this->assertModelExists($transaction);

        $this->actingAs($user)->delete(route('transactions.unflag', $transaction));
        $this->actingAs($user)->delete(route('transactions.destroy', $transaction));

        $this->assertModelMissing($transaction);
    });

    it('still allows editing a flagged transaction', function () {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->for($user)->create(['flagged_at' => now(), 'amount' => -1000]);

        $this->actingAs($user)
            ->patch(route('transactions.update', $transaction), [
                'user_id' => $user->id,
                'category_id' => $transaction->category_id,
                'date' => '2026-11-28',
                'amount' => 2500,
                'description' => null,
                'is_refund' => '0',
            ])
            ->assertSessionHasNoErrors();

        expect($transaction->fresh()->amount)->toBe(-2500)
            ->and($transaction->fresh()->flagged_at)->not->toBeNull();
    });

    it('lets a global admin delete a flagged transaction', function () {
        $transaction = Transaction::factory()->create(['flagged_at' => now()]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->delete(route('transactions.destroy', $transaction));

        $this->assertModelMissing($transaction);
    });

    it('returns 403 for a transaction of another household', function () {
        $user = User::factory()->create();
        $foreign = Transaction::factory()->create();

        $this->actingAs($user)->delete(route('transactions.destroy', $foreign))->assertForbidden();

        $this->assertModelExists($foreign);
    });
});
