<?php

use App\Actions\Household\UpdateHousehold;
use App\Models\Household;

it('renames the household', function () {
    $household = Household::factory()->create(['name' => 'Old name']);

    app(UpdateHousehold::class)->handle($household, ['name' => 'Müller family']);

    expect($household->fresh()->name)->toBe('Müller family');
});
