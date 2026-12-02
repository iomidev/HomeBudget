<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('a member archives a category of their household', function () {
    $owner = User::factory()->create();
    $member = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $category = Category::factory()->for($owner->currentHousehold())->create();

    $this->actingAs($member)
        ->post(route('categories.archive', $category))
        ->assertRedirect(route('categories.index'));

    expect($category->fresh()->archived_at)->not->toBeNull();
});

test('a member unarchives a category of their household', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user->currentHousehold())->create(['archived_at' => now()]);

    $this->actingAs($user)
        ->delete(route('categories.unarchive', $category))
        ->assertRedirect(route('categories.index'));

    expect($category->fresh()->archived_at)->toBeNull();
});

test('a subcategory of an archived main category cannot be unarchived', function () {
    $user = User::factory()->create();
    $food = Category::factory()->for($user->currentHousehold())->create(['archived_at' => now()]);
    $groceries = Category::factory()->childOf($food)->create(['archived_at' => now()]);

    $this->actingAs($user)
        ->delete(route('categories.unarchive', $groceries))
        ->assertSessionHasErrors(['category' => 'Unarchive the main category first.']);

    expect($groceries->fresh()->archived_at)->not->toBeNull();
});

test('a category of another household gets 403 for archive and unarchive', function () {
    $user = User::factory()->create();
    $active = Category::factory()->create();
    $archived = Category::factory()->create(['archived_at' => now()]);

    $this->actingAs($user)->post(route('categories.archive', $active))->assertForbidden();
    $this->actingAs($user)->delete(route('categories.unarchive', $archived))->assertForbidden();

    expect($active->fresh()->archived_at)->toBeNull()
        ->and($archived->fresh()->archived_at)->not->toBeNull();
});

test('archived categories stay on the list but are no longer offered as parents', function () {
    $user = User::factory()->create();
    $food = Category::factory()->for($user->currentHousehold())->create(['name' => 'Food']);
    $this->actingAs($user)->post(route('categories.archive', $food));

    $this->actingAs($user)
        ->get(route('categories.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('categories.0.name', 'Food')
            ->where('categories.0.archived', true));

    $this->actingAs($user)
        ->get(route('categories.create'))
        ->assertInertia(fn (Assert $page) => $page->where('parents', []));
});
