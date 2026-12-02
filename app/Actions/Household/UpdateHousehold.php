<?php

namespace App\Actions\Household;

use App\Models\Household;

final class UpdateHousehold
{
    /**
     * Rename the household.
     *
     * @param  array{name: string}  $input
     */
    public function handle(Household $household, array $input): Household
    {
        $household->update(['name' => $input['name']]);

        return $household;
    }
}
