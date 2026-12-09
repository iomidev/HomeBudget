<?php

use App\Concerns\TransferValidationRules;
use App\Enums\UserRole;
use App\Models\Household;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\MessageBag;

/**
 * Validate transfer input with the trait's rules and messages and return the errors.
 *
 * @param  array<string, mixed>  $data
 */
function transferErrors(Household $household, array $data): MessageBag
{
    $rules = new class
    {
        use TransferValidationRules {
            transferRules as public;
            transferMessages as public;
        }
    };

    return Validator::make($data, $rules->transferRules($household), $rules->transferMessages())->errors();
}

/**
 * Valid input for a transfer from $from to $to.
 *
 * @return array<string, mixed>
 */
function transferInput(User $from, User $to, array $overrides = []): array
{
    return [
        'from_user_id' => $from->id,
        'to_user_id' => $to->id,
        'amount' => 20000,
        'date' => '2026-12-01',
        'description' => 'Rent share',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->household = $this->owner->currentHousehold();
    $this->partner = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);
});

it('accepts a transfer between two members of the household', function () {
    expect(transferErrors($this->household, transferInput($this->partner, $this->owner))->all())->toBe([]);
});

it('requires sender and receiver to be different members', function () {
    expect(transferErrors($this->household, transferInput($this->owner, $this->owner))->first('to_user_id'))
        ->toBe('The sender and receiver must be different members.');
});

it('requires the sender to be a member of the household', function () {
    $stranger = User::factory()->create();

    expect(transferErrors($this->household, transferInput($stranger, $this->owner))->first('from_user_id'))
        ->toBe('The sender must be a member of your household.');
});

it('requires the receiver to be a member of the household', function () {
    $stranger = User::factory()->create();

    expect(transferErrors($this->household, transferInput($this->owner, $stranger))->first('to_user_id'))
        ->toBe('The receiver must be a member of your household.');
});

it('requires the amount as positive whole cents', function (mixed $amount) {
    expect(transferErrors($this->household, transferInput($this->owner, $this->partner, ['amount' => $amount]))->keys())
        ->toBe(['amount']);
})->with([
    'zero' => 0,
    'negative' => -100,
    'decimal' => '200.50',
    'too large' => 10_000_000_000,
    'missing' => '',
]);

it('validates the date and description', function (array $overrides, string $field) {
    expect(transferErrors($this->household, transferInput($this->owner, $this->partner, $overrides))->keys())
        ->toBe([$field]);
})->with([
    'missing date' => [['date' => ''], 'date'],
    'invalid date' => [['date' => '01.12.2026'], 'date'],
    'description too long' => [['description' => str_repeat('a', 256)], 'description'],
]);

it('treats the description as optional', function () {
    expect(transferErrors($this->household, transferInput($this->owner, $this->partner, ['description' => null]))->all())
        ->toBe([]);
});
