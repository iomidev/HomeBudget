<?php

use App\Actions\Transaction\CreateTransaction;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\User;

it('records an expense as a negative amount for the chosen member, entered by the acting user', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $partner = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    $supermarket = Category::factory()->for($household)->create();

    $transaction = app(CreateTransaction::class)->handle($household, $owner, [
        'user_id' => $partner->id,
        'category_id' => $supermarket->id,
        'date' => '2026-11-28',
        'amount' => 4250,
        'description' => 'Weekly shop',
        'is_refund' => false,
    ]);

    expect($transaction->household_id)->toBe($household->id)
        ->and($transaction->user_id)->toBe($partner->id)
        ->and($transaction->created_by)->toBe($owner->id)
        ->and($transaction->amount)->toBe(-4250)
        ->and($transaction->date->toDateString())->toBe('2026-11-28')
        ->and($transaction->description)->toBe('Weekly shop');
});

it('records income as positive and a refund on an expense as positive', function () {
    $user = User::factory()->create();
    $household = $user->currentHousehold();
    $salary = Category::factory()->for($household)->income()->create();
    $supermarket = Category::factory()->for($household)->create();
    $action = app(CreateTransaction::class);
    $input = ['user_id' => $user->id, 'date' => '2026-11-28', 'amount' => 1000, 'description' => null];

    $income = $action->handle($household, $user, [...$input, 'category_id' => $salary->id, 'is_refund' => false]);
    $refund = $action->handle($household, $user, [...$input, 'category_id' => $supermarket->id, 'is_refund' => true]);

    expect($income->amount)->toBe(1000)
        ->and($refund->amount)->toBe(1000);
});

it('refuses a category or member from another household', function (string $foreign) {
    $user = User::factory()->create();
    $household = $user->currentHousehold();
    $ownCategory = Category::factory()->for($household)->create();

    $input = [
        'user_id' => $foreign === 'member' ? User::factory()->create()->id : $user->id,
        'category_id' => $foreign === 'category' ? Category::factory()->create()->id : $ownCategory->id,
        'date' => '2026-11-28',
        'amount' => 1000,
        'description' => null,
        'is_refund' => false,
    ];

    expect(fn () => app(CreateTransaction::class)->handle($household, $user, $input))
        ->toThrow(InvalidArgumentException::class, "The {$foreign} does not belong to the household.");

    expect($household->transactions()->count())->toBe(0);
})->with(['category', 'member']);
