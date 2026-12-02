<?php

use App\Enums\CategoryType;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['categories.index', 'categories.create']);

describe('index', function () {
    test('lists main categories with their subcategories beneath, alphabetically', function () {
        $user = User::factory()->create();
        $household = $user->currentHousehold();
        $food = Category::factory()->for($household)->create(['name' => 'Food']);
        Category::factory()->childOf($food)->create(['name' => 'Restaurants']);
        Category::factory()->childOf($food)->create(['name' => 'Groceries']);
        Category::factory()->for($household)->income()->create(['name' => 'Salary']);

        $this->actingAs($user)
            ->get(route('categories.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('categories/Index')
                ->has('categories', 2)
                ->where('categories.0.name', 'Food')
                ->where('categories.0.can_delete', false)
                ->where('categories.0.children.0.name', 'Groceries')
                ->where('categories.0.children.1.name', 'Restaurants')
                ->where('categories.0.children.0.can_delete', true)
                ->where('categories.1.name', 'Salary')
                ->where('categories.1.type', 'income')
                ->where('canCreate', true));
    });

    test('does not list categories of other households', function () {
        $user = User::factory()->create();
        Category::factory()->create();

        $this->actingAs($user)
            ->get(route('categories.index'))
            ->assertInertia(fn (Assert $page) => $page->has('categories', 0));
    });

    test('a user without a household gets 403', function () {
        $user = User::factory()->create();
        $user->households()->detach();

        $this->actingAs($user->fresh())->get(route('categories.index'))->assertForbidden();
    });
});

describe('create and store', function () {
    test('the form offers only active main categories of the household as parents', function () {
        $user = User::factory()->create();
        $food = Category::factory()->for($user->currentHousehold())->create(['name' => 'Food']);
        Category::factory()->childOf($food)->create();
        Category::factory()->for($user->currentHousehold())->create(['archived_at' => now()]);
        Category::factory()->create();

        $this->actingAs($user)
            ->get(route('categories.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('categories/Create')
                ->where('parents', [['id' => $food->id, 'name' => 'Food', 'type' => 'expense']]));
    });

    test('a member stores a subcategory in their household', function () {
        $owner = User::factory()->create();
        $member = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
        $food = Category::factory()->for($owner->currentHousehold())->create();

        $this->actingAs($member)
            ->post(route('categories.store'), ['name' => 'Groceries', 'type' => 'expense', 'parent_id' => $food->id])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('categories.index'));

        $groceries = Category::firstWhere('name', 'Groceries');

        expect($groceries->household_id)->toBe($owner->currentHousehold()->id)
            ->and($groceries->parent_id)->toBe($food->id);
    });

    test('a parent from another household is rejected', function () {
        $user = User::factory()->create();
        $foreignFood = Category::factory()->create();

        $this->actingAs($user)
            ->post(route('categories.store'), ['name' => 'Groceries', 'type' => 'expense', 'parent_id' => $foreignFood->id])
            ->assertSessionHasErrors('parent_id');

        $this->assertDatabaseMissing('categories', ['name' => 'Groceries']);
    });

    test('the category rules are applied', function () {
        $user = User::factory()->create();
        $food = Category::factory()->for($user->currentHousehold())->create(['name' => 'Food']);

        $this->actingAs($user)
            ->post(route('categories.store'), ['name' => 'Food', 'type' => 'income', 'parent_id' => $food->id])
            ->assertSessionHasErrors('parent_id');
    });

    test('a user without a household gets 403', function () {
        $user = User::factory()->create();
        $user->households()->detach();

        $this->actingAs($user->fresh())
            ->post(route('categories.store'), ['name' => 'Food', 'type' => 'expense'])
            ->assertForbidden();
    });
});

describe('edit and update', function () {
    test('the edit form offers other main categories as parents, not the category itself', function () {
        $user = User::factory()->create();
        $food = Category::factory()->for($user->currentHousehold())->create(['name' => 'Food']);
        $holiday = Category::factory()->for($user->currentHousehold())->create(['name' => 'Holiday']);

        $this->actingAs($user)
            ->get(route('categories.edit', $food))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('categories/Edit')
                ->where('category.id', $food->id)
                ->where('category.has_children', false)
                ->where('parents', [['id' => $holiday->id, 'name' => 'Holiday', 'type' => 'expense']]));
    });

    test('a member updates a category of their household', function () {
        $user = User::factory()->create();
        $snacks = Category::factory()->for($user->currentHousehold())->create(['name' => 'Snacks']);

        $this->actingAs($user)
            ->patch(route('categories.update', $snacks), ['name' => 'Sweets', 'type' => 'income'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('categories.index'));

        expect($snacks->fresh()->name)->toBe('Sweets')
            ->and($snacks->fresh()->type)->toBe(CategoryType::Income);
    });

    test('a category of another household gets 403 for edit and update', function () {
        $user = User::factory()->create();
        $foreign = Category::factory()->create(['name' => 'Theirs']);

        $this->actingAs($user)->get(route('categories.edit', $foreign))->assertForbidden();
        $this->actingAs($user)
            ->patch(route('categories.update', $foreign), ['name' => 'Mine', 'type' => 'expense'])
            ->assertForbidden();

        expect($foreign->fresh()->name)->toBe('Theirs');
    });
});

describe('destroy', function () {
    test('a member deletes a category without subcategories', function () {
        $user = User::factory()->create();
        $category = Category::factory()->for($user->currentHousehold())->create();

        $this->actingAs($user)
            ->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertModelMissing($category);
    });

    test('a main category with subcategories gets 403', function () {
        $user = User::factory()->create();
        $food = Category::factory()->for($user->currentHousehold())->create();
        Category::factory()->childOf($food)->create();

        $this->actingAs($user)->delete(route('categories.destroy', $food))->assertForbidden();

        $this->assertModelExists($food);
    });

    test('a category used by transactions gets 403 and is offered for archiving instead', function () {
        $user = User::factory()->create();
        $supermarket = Category::factory()->for($user->currentHousehold())->create(['name' => 'Supermarket']);
        Transaction::factory()->for($user)->for($supermarket)->create();

        $this->actingAs($user)->delete(route('categories.destroy', $supermarket))->assertForbidden();
        $this->assertModelExists($supermarket);

        $this->actingAs($user)
            ->get(route('categories.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.0.can_delete', false)
                ->where('categories.0.can_update', true));
    });

    test('a subcategory used by transactions is not deletable on the list', function () {
        $user = User::factory()->create();
        $food = Category::factory()->for($user->currentHousehold())->create();
        $groceries = Category::factory()->childOf($food)->create();
        Transaction::factory()->for($user)->for($groceries)->create();

        $this->actingAs($user)
            ->get(route('categories.index'))
            ->assertInertia(fn (Assert $page) => $page->where('categories.0.children.0.can_delete', false));
    });

    test('a global admin gets 403 instead of a server error for a used category', function () {
        $owner = User::factory()->create();
        $supermarket = Category::factory()->for($owner->currentHousehold())->create();
        Transaction::factory()->for($owner)->for($supermarket)->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)->delete(route('categories.destroy', $supermarket))->assertForbidden();

        $this->assertModelExists($supermarket);
    });

    test('a category of another household gets 403', function () {
        $user = User::factory()->create();
        $foreign = Category::factory()->create();

        $this->actingAs($user)->delete(route('categories.destroy', $foreign))->assertForbidden();

        $this->assertModelExists($foreign);
    });
});
