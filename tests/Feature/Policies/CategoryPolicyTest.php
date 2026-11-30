<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

test('owner and members of the household may view, update and delete its category', function (UserRole $role, string $ability) {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    $category = Category::factory()->for($household)->create();
    $user = $role === UserRole::Owner ? $owner : $member;

    expect($user->can($ability, $category))->toBeTrue();
})->with([
    'owner' => UserRole::Owner,
    'member' => UserRole::Member,
])->with(['view', 'update', 'delete']);

test('a user from another household may not view, update or delete the category', function (string $ability) {
    $category = Category::factory()->create();
    $stranger = User::factory()->create();

    expect($stranger->can($ability, $category))->toBeFalse();
})->with(['view', 'update', 'delete']);

test('a user with a household may list and create categories', function (string $ability) {
    expect(User::factory()->create()->can($ability, Category::class))->toBeTrue();
})->with(['viewAny', 'create']);

test('a user without a household may not list or create categories', function (string $ability) {
    $user = User::factory()->create();
    $user->households()->detach();

    expect($user->fresh()->can($ability, Category::class))->toBeFalse();
})->with(['viewAny', 'create']);

test('a main category with subcategories may not be deleted, only its subcategories', function () {
    $user = User::factory()->create();
    $food = Category::factory()->for($user->currentHousehold())->create();
    $groceries = Category::factory()->childOf($food)->create();

    expect($user->can('delete', $food))->toBeFalse()
        ->and($user->can('update', $food))->toBeTrue()
        ->and($user->can('delete', $groceries))->toBeTrue();
});

test('a global admin may do anything with a category of a household they do not belong to', function (string $ability) {
    $category = Category::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $category))->toBeTrue();
})->with(['view', 'update', 'delete']);
