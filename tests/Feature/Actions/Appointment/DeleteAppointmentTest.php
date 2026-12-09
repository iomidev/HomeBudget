<?php

use App\Actions\Appointment\DeleteAppointment;
use App\Models\Appointment;
use App\Models\User;

it('deletes only the given appointment', function () {
    $user = User::factory()->create();
    [$appointment, $other] = Appointment::factory()->count(2)->ownedBy($user)->create();

    app(DeleteAppointment::class)->handle($appointment);

    $this->assertModelMissing($appointment);
    $this->assertModelExists($other);
});
