<?php

use App\Actions\Household\DeleteHousehold;
use App\Actions\Household\RemoveHouseholdMember;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\QueryException;

it('belongs to a household, a member, a category and the user who entered it', function () {
    $transaction = Transaction::factory()->create();

    expect($transaction->household->is($transaction->user->currentHousehold()))->toBeTrue()
        ->and($transaction->category->household_id)->toBe($transaction->household_id)
        ->and($transaction->creator->is($transaction->user))->toBeTrue()
        ->and($transaction->amount)->toBeLessThan(0);
});

it('rejects an amount of 0', function () {
    expect(fn () => Transaction::factory()->create(['amount' => 0]))
        ->toThrow(QueryException::class, 'transactions_amount_not_zero');
});

it('prevents deleting a category that has transactions', function () {
    $transaction = Transaction::factory()->create();

    expect(fn () => $transaction->category->delete())->toThrow(QueryException::class);
    $this->assertModelExists($transaction);
});

it('is deleted together with its household, categories and members', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    $food = Category::factory()->for($household)->create();
    $groceries = Category::factory()->childOf($food)->create();
    $ownersTransaction = Transaction::factory()->for($owner)->for($groceries)->create();
    $membersTransaction = Transaction::factory()->for($member)->for($food)->create();

    app(DeleteHousehold::class)->handle($household);

    $this->assertModelMissing($ownersTransaction);
    $this->assertModelMissing($membersTransaction);
    $this->assertModelMissing($food);
});

it('is deleted when its member is removed, while transactions they entered for others remain', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    $membersOwn = Transaction::factory()->for($member)->create();
    $enteredForOwner = Transaction::factory()->for($owner)->create(['created_by' => $member->id]);

    app(RemoveHouseholdMember::class)->handle($household, $member);

    $this->assertModelMissing($membersOwn);
    $this->assertModelExists($enteredForOwner);
    expect($enteredForOwner->fresh()->created_by)->toBeNull();
});

it('is limited to the given household by forHousehold()', function () {
    $own = Transaction::factory()->create();
    Transaction::factory()->create();

    expect(Transaction::forHousehold($own->household)->pluck('id')->all())->toBe([$own->id]);
});

it('is deleted with the household even when it belongs to an admin who keeps their account', function () {
    $household = User::factory()->create()->currentHousehold();
    $admin = User::factory()->hasAttached($household)->create(['role' => UserRole::Admin]);
    $category = Category::factory()->for($household)->create();
    $adminsTransaction = Transaction::factory()->for($admin)->for($category)->create();

    app(DeleteHousehold::class)->handle($household);

    $this->assertModelExists($admin);
    $this->assertModelMissing($adminsTransaction);
    $this->assertModelMissing($category);
});
