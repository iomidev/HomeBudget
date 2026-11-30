<?php

namespace App\Models\Concerns;

use App\Models\Household;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * For budget models that have a household_id column.
 *
 * Queries are never scoped automatically: always call forHousehold() with the
 * user's current household, e.g. Account::forHousehold($user->currentHousehold()).
 *
 * @property int $household_id
 * @property-read Household $household
 */
trait BelongsToHousehold
{
    /**
     * Get the household the record belongs to.
     *
     * @return BelongsTo<Household, $this>
     */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    /**
     * Limit the query to records of the given household.
     *
     * A null household (a user without a membership) matches no records, so
     * a missing household can never widen a query to every household's data.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function forHousehold(Builder $query, ?Household $household): void
    {
        if ($household === null) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where($this->qualifyColumn('household_id'), $household->getKey());
    }
}
