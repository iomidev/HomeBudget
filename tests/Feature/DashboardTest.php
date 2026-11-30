<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('the authenticated user\'s household is shared with the page', function () {
    $user = User::factory()->create();
    $household = $user->households()->sole();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.household', [
                'id' => $household->id,
                'user_id' => $user->id,
                'name' => $household->name,
                'currency' => 'EUR',
            ]));
});
