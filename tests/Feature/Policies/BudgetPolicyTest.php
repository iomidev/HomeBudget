<?php

use App\Enums\UserRole;
use App\Models\Budget;
use App\Models\Category;
use App\Models\User;

test('owner and members of the household may view, update and delete its budgets', function (UserRole $role, string $ability) {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    $budget = Budget::factory()->for(Category::factory()->for($household))->create(['household_id' => $household->id]);
    $user = $role === UserRole::Owner ? $owner : $member;

    expect($user->can($ability, $budget))->toBeTrue();
})->with([
    'owner' => UserRole::Owner,
    'member' => UserRole::Member,
])->with(['view', 'update', 'delete']);

test('a user from another household may not view, update or delete the budget', function (string $ability) {
    $budget = Budget::factory()->create();
    $stranger = User::factory()->create();

    expect($stranger->can($ability, $budget))->toBeFalse();
})->with(['view', 'update', 'delete']);

test('a user with a household may see and set budgets', function (string $ability) {
    expect(User::factory()->create()->can($ability, Budget::class))->toBeTrue();
})->with(['viewAny', 'create']);

test('a user without a household may not see or set budgets', function (string $ability) {
    $user = User::factory()->create();
    $user->households()->detach();

    expect($user->fresh()->can($ability, Budget::class))->toBeFalse();
})->with(['viewAny', 'create']);

test('a global admin may do anything with a budget of a household they do not belong to', function (string $ability) {
    $budget = Budget::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $budget))->toBeTrue();
})->with(['view', 'update', 'delete']);
