<?php

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Valid input for recording a transaction of $user in $category.
 *
 * @return array<string, mixed>
 */
function transactionInput(User $user, Category $category, array $overrides = []): array
{
    return [
        'user_id' => $user->id,
        'category_id' => $category->id,
        'date' => '2026-11-28',
        'amount' => 4250,
        'description' => 'Weekly shop',
        'is_refund' => '0',
        ...$overrides,
    ];
}

test('guests are redirected to the login page', function () {
    $this->get(route('transactions.create'))->assertRedirect(route('login'));
});

describe('create and store', function () {
    test('the form offers the members and only active categories, with today and the current user as defaults', function () {
        $this->travelTo(now()->setDate(2026, 11, 28));
        $owner = User::factory()->create(['name' => 'Anna']);
        $household = $owner->currentHousehold();
        $partner = User::factory()->hasAttached($household)->create(['name' => 'Ben', 'role' => UserRole::Member]);
        $food = Category::factory()->for($household)->create(['name' => 'Food']);
        $groceries = Category::factory()->childOf($food)->create(['name' => 'Groceries']);
        Category::factory()->for($household)->create(['name' => 'Old', 'archived_at' => now()]);
        Category::factory()->create(['name' => 'Foreign']);

        $this->actingAs($partner)
            ->get(route('transactions.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('transactions/Create')
                ->where('members', [['id' => $owner->id, 'name' => 'Anna'], ['id' => $partner->id, 'name' => 'Ben']])
                ->where('categories', [
                    ['id' => $food->id, 'name' => 'Food', 'parent_name' => null, 'type' => 'expense'],
                    ['id' => $groceries->id, 'name' => 'Groceries', 'parent_name' => 'Food', 'type' => 'expense'],
                ])
                ->where('defaults', ['user_id' => $partner->id, 'date' => '2026-11-28'])
                ->where('currency', 'EUR'));
    });

    test('a member records an expense for another member, stored negative and entered by them', function () {
        $owner = User::factory()->create();
        $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
        $supermarket = Category::factory()->for($owner->currentHousehold())->create();

        $this->actingAs($partner)
            ->post(route('transactions.store'), transactionInput($owner, $supermarket))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('transactions.index', ['month' => '2026-11']));

        $transaction = Transaction::sole();

        expect($transaction->user_id)->toBe($owner->id)
            ->and($transaction->created_by)->toBe($partner->id)
            ->and($transaction->household_id)->toBe($owner->currentHousehold()->id)
            ->and($transaction->amount)->toBe(-4250);
    });

    test('a refund on an expense category is stored positive', function () {
        $user = User::factory()->create();
        $supermarket = Category::factory()->for($user->currentHousehold())->create();

        $this->actingAs($user)
            ->post(route('transactions.store'), transactionInput($user, $supermarket, ['is_refund' => '1']))
            ->assertSessionHasNoErrors();

        expect(Transaction::sole()->amount)->toBe(4250);
    });

    test('a member or category of another household is rejected', function (string $field) {
        $user = User::factory()->create();
        $category = Category::factory()->for($user->currentHousehold())->create();
        $foreign = $field === 'user_id' ? User::factory()->create()->id : Category::factory()->create()->id;

        $this->actingAs($user)
            ->post(route('transactions.store'), transactionInput($user, $category, [$field => $foreign]))
            ->assertSessionHasErrors($field);

        expect(Transaction::count())->toBe(0);
    })->with(['user_id', 'category_id']);

    test('an archived category cannot be used for a new transaction', function () {
        $user = User::factory()->create();
        $archived = Category::factory()->for($user->currentHousehold())->create(['archived_at' => now()]);

        $this->actingAs($user)
            ->post(route('transactions.store'), transactionInput($user, $archived))
            ->assertSessionHasErrors('category_id');
    });

    test('the input is validated', function (array $overrides, string $field) {
        $user = User::factory()->create();
        $category = Category::factory()->for($user->currentHousehold())->create();

        $this->actingAs($user)
            ->post(route('transactions.store'), transactionInput($user, $category, $overrides))
            ->assertSessionHasErrors($field);
    })->with([
        'zero amount' => [['amount' => 0], 'amount'],
        'negative amount' => [['amount' => -100], 'amount'],
        'decimal amount' => [['amount' => '42.50'], 'amount'],
        'amount too large' => [['amount' => 10_000_000_000], 'amount'],
        'missing date' => [['date' => ''], 'date'],
        'invalid date' => [['date' => '28.11.2026'], 'date'],
        'description too long' => [['description' => str_repeat('a', 256)], 'description'],
    ]);

    test('a user without a household gets 403', function () {
        $user = User::factory()->create();
        $user->households()->detach();

        $this->actingAs($user->fresh())->get(route('transactions.create'))->assertForbidden();
    });
});

describe('edit and update', function () {
    test('the edit form shows the positive amount, the refund flag and the archived current category', function () {
        $user = User::factory()->create();
        $old = Category::factory()->for($user->currentHousehold())->create(['name' => 'Old', 'archived_at' => now()]);
        $active = Category::factory()->for($user->currentHousehold())->create(['name' => 'Active']);
        $refund = Transaction::factory()->for($user)->for($old)->create(['amount' => 1500, 'date' => '2026-10-03']);

        $this->actingAs($user)
            ->get(route('transactions.edit', $refund))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('transactions/Edit')
                ->where('transaction.amount', 1500)
                ->where('transaction.is_refund', true)
                ->where('transaction.date', '2026-10-03')
                ->where('categories', [
                    ['id' => $active->id, 'name' => 'Active', 'parent_name' => null, 'type' => 'expense'],
                    ['id' => $old->id, 'name' => 'Old', 'parent_name' => null, 'type' => 'expense'],
                ]));
    });

    test('a member updates a transaction and may keep its archived category', function () {
        $user = User::factory()->create();
        $old = Category::factory()->for($user->currentHousehold())->create();
        $transaction = Transaction::factory()->for($user)->for($old)->create(['amount' => -1000]);
        $old->update(['archived_at' => now()]);

        $this->actingAs($user)
            ->patch(route('transactions.update', $transaction), transactionInput($user, $old, ['amount' => 2000, 'date' => '2026-10-15']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('transactions.index', ['month' => '2026-10']));

        expect($transaction->fresh()->amount)->toBe(-2000);
    });

    test('a transaction of another household gets 403 for edit and update', function () {
        $user = User::factory()->create();
        $foreign = Transaction::factory()->create(['amount' => -1000]);

        $this->actingAs($user)->get(route('transactions.edit', $foreign))->assertForbidden();
        $this->actingAs($user)
            ->patch(route('transactions.update', $foreign), transactionInput($foreign->user, $foreign->category))
            ->assertForbidden();

        expect($foreign->fresh()->amount)->toBe(-1000);
    });
});
