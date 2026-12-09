<?php

use App\Actions\User\DeleteUserAccount;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;

it('deletes the user with their memberships, sessions and password reset token', function () {
    $user = User::factory()->create();
    Password::broker()->createToken($user);
    DB::table('sessions')->insert([
        'id' => 'user-session',
        'user_id' => $user->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    app(DeleteUserAccount::class)->handle($user);

    $this->assertModelMissing($user);
    $this->assertDatabaseMissing('household_user', ['user_id' => $user->id]);
    $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
    $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
});

it('deletes the transfers the user sent or received, and keeps others', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    [$partner, $child] = User::factory()->count(2)->hasAttached($household)->create(['role' => UserRole::Member]);
    $sent = Transfer::factory()->between($partner, $owner)->create();
    $received = Transfer::factory()->between($owner, $partner)->create();
    $enteredForOthers = Transfer::factory()->between($owner, $child)->create(['created_by' => $partner->id]);

    app(DeleteUserAccount::class)->handle($partner);

    $this->assertModelMissing($partner);
    $this->assertModelMissing($sent);
    $this->assertModelMissing($received);
    expect($enteredForOthers->fresh()->created_by)->toBeNull();
});

it('deletes the user\'s appointments and keeps the other members\' appointments', function () {
    $owner = User::factory()->create();
    $partner = User::factory()->hasAttached($owner->currentHousehold())->create(['role' => UserRole::Member]);
    $partnersAppointments = Appointment::factory()->count(2)->ownedBy($partner)->create();
    $ownersAppointment = Appointment::factory()->ownedBy($owner)->create();

    app(DeleteUserAccount::class)->handle($partner);

    $this->assertModelMissing($partnersAppointments[0]);
    $this->assertModelMissing($partnersAppointments[1]);
    $this->assertModelExists($ownersAppointment);
});
