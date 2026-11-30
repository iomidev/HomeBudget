<?php

use App\Actions\User\DeleteUserAccount;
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
