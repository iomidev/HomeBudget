<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

it('lets a member archive a category of their household', function () {
    $owner = User::factory()->create();
    $member = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $category = Category::factory()->for($owner->currentHousehold())->create();

    $this->actingAs($member)
        ->post(route('categories.archive', $category))
        ->assertRedirect(route('categories.index'));

    expect($category->fresh()->archived_at)->not->toBeNull();
});

it('lets a member unarchive a category of their household', function () {
    $user = User::factory()->create();
    $category = Category::factory()->for($user->currentHousehold())->create(['archived_at' => now()]);

    $this->actingAs($user)
        ->delete(route('categories.unarchive', $category))
        ->assertRedirect(route('categories.index'));

    expect($category->fresh()->archived_at)->toBeNull();
});

it('does not unarchive a subcategory of an archived main category', function () {
    $user = User::factory()->create();
    $food = Category::factory()->for($user->currentHousehold())->create(['archived_at' => now()]);
    $groceries = Category::factory()->childOf($food)->create(['archived_at' => now()]);

    $this->actingAs($user)
        ->delete(route('categories.unarchive', $groceries))
        ->assertSessionHasErrors(['category' => 'Unarchive the main category first.']);

    expect($groceries->fresh()->archived_at)->not->toBeNull();
});

it('returns 403 for archiving and unarchiving a category of another household', function () {
    $user = User::factory()->create();
    $active = Category::factory()->create();
    $archived = Category::factory()->create(['archived_at' => now()]);

    $this->actingAs($user)->post(route('categories.archive', $active))->assertForbidden();
    $this->actingAs($user)->delete(route('categories.unarchive', $archived))->assertForbidden();

    expect($active->fresh()->archived_at)->toBeNull()
        ->and($archived->fresh()->archived_at)->not->toBeNull();
});

it('keeps archived categories on the list but no longer offers them as parents', function () {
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
