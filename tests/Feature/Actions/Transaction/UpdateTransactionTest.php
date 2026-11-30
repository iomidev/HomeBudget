<?php

use App\Actions\Transaction\UpdateTransaction;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\User;

it('changes the transaction and derives the sign again from the new category', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $partner = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    $transaction = Transaction::factory()->for($owner)->create(['amount' => -4250, 'created_by' => $owner->id]);
    $salary = Category::factory()->for($household)->income()->create();

    app(UpdateTransaction::class)->handle($transaction, [
        'user_id' => $partner->id,
        'category_id' => $salary->id,
        'date' => '2026-11-30',
        'amount' => 300000,
        'description' => 'November salary',
        'is_refund' => false,
    ]);

    $transaction->refresh();

    expect($transaction->user_id)->toBe($partner->id)
        ->and($transaction->category_id)->toBe($salary->id)
        ->and($transaction->amount)->toBe(300000)
        ->and($transaction->date->toDateString())->toBe('2026-11-30')
        ->and($transaction->description)->toBe('November salary')
        ->and($transaction->created_by)->toBe($owner->id);
});

it('refuses a category or member from another household', function (string $foreign) {
    $transaction = Transaction::factory()->create();
    $original = $transaction->only(['user_id', 'category_id', 'amount']);

    $input = [
        'user_id' => $foreign === 'member' ? User::factory()->create()->id : $transaction->user_id,
        'category_id' => $foreign === 'category' ? Category::factory()->create()->id : $transaction->category_id,
        'date' => '2026-11-28',
        'amount' => 1000,
        'description' => null,
        'is_refund' => false,
    ];

    expect(fn () => app(UpdateTransaction::class)->handle($transaction, $input))
        ->toThrow(InvalidArgumentException::class, "The {$foreign} does not belong to the household.");

    expect($transaction->fresh()->only(['user_id', 'category_id', 'amount']))->toBe($original);
})->with(['category', 'member']);
