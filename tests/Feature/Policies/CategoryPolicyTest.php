<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

it('lets the owner and members of the household view, update and delete its category', function (UserRole $role, string $ability) {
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

it('does not let a user from another household view, update or delete the category', function (string $ability) {
    $category = Category::factory()->create();
    $stranger = User::factory()->create();

    expect($stranger->can($ability, $category))->toBeFalse();
})->with(['view', 'update', 'delete']);

it('lets a user with a household list and create categories', function (string $ability) {
    expect(User::factory()->create()->can($ability, Category::class))->toBeTrue();
})->with(['viewAny', 'create']);

it('does not let a user without a household list or create categories', function (string $ability) {
    $user = User::factory()->create();
    $user->households()->detach();

    expect($user->fresh()->can($ability, Category::class))->toBeFalse();
})->with(['viewAny', 'create']);

it('does not allow deleting a main category with subcategories, only its subcategories', function () {
    $user = User::factory()->create();
    $food = Category::factory()->for($user->currentHousehold())->create();
    $groceries = Category::factory()->childOf($food)->create();

    expect($user->can('delete', $food))->toBeFalse()
        ->and($user->can('update', $food))->toBeTrue()
        ->and($user->can('delete', $groceries))->toBeTrue();
});

it('lets a global admin do anything with a category of a household they do not belong to', function (string $ability) {
    $category = Category::factory()->create();
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can($ability, $category))->toBeTrue();
})->with(['view', 'update', 'delete']);

it('does not allow deleting a category used by transactions, but still allows updating it', function () {
    $user = User::factory()->create();
    $supermarket = Category::factory()->for($user->currentHousehold())->create();
    Transaction::factory()->for($user)->for($supermarket)->create();

    expect($user->can('delete', $supermarket))->toBeFalse()
        ->and($user->can('update', $supermarket))->toBeTrue();
});

it('gives the same answer with the preloaded transactions flag as with the query', function (bool $withTransaction) {
    $user = User::factory()->create();
    $category = Category::factory()->for($user->currentHousehold())->create();
    if ($withTransaction) {
        Transaction::factory()->for($user)->for($category)->create();
    }

    $preloaded = Category::query()->withExists('transactions')->findOrFail($category->id);

    expect($user->can('delete', $preloaded))->toBe(! $withTransaction)
        ->and($user->can('delete', $category->fresh()))->toBe(! $withTransaction);
})->with([
    'with a transaction' => true,
    'without transactions' => false,
]);

it('does not let a global admin delete a category with subcategories or transactions either', function (string $dependency) {
    $owner = User::factory()->create();
    $category = Category::factory()->for($owner->currentHousehold())->create();
    if ($dependency === 'subcategory') {
        Category::factory()->childOf($category)->create();
    } else {
        Transaction::factory()->for($owner)->for($category)->create();
    }
    $admin = User::factory()->create(['role' => UserRole::Admin]);

    expect($admin->can('delete', $category))->toBeFalse()
        ->and($admin->can('update', $category))->toBeTrue();
})->with(['subcategory', 'transaction']);
