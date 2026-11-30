<?php

use App\Models\Concerns\BelongsToHousehold;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * A model using the trait on household_user, an existing table with a
 * household_id column, so the test needs no schema of its own.
 */
function householdScopedModel(): Model
{
    return new class extends Model
    {
        use BelongsToHousehold;

        protected $table = 'household_user';
    };
}

it('limits the query to records of the given household', function () {
    $user = User::factory()->create();
    User::factory()->create();

    $userIds = householdScopedModel()->newQuery()
        ->forHousehold($user->currentHousehold())
        ->pluck('user_id')
        ->all();

    expect($userIds)->toBe([$user->id]);
});

it('matches no records when there is no household', function () {
    User::factory()->count(2)->create();

    expect(householdScopedModel()->newQuery()->forHousehold(null)->count())->toBe(0);
});

it('resolves the household the record belongs to', function () {
    $user = User::factory()->create();

    $record = householdScopedModel()->newQuery()->where('user_id', $user->id)->sole();

    expect($record->household->is($user->currentHousehold()))->toBeTrue();
});
