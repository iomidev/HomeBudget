<?php

use App\Actions\Household\DeleteHousehold;
use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\Category;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

it('deletes the household and the accounts of all its members, owner included', function () {
    $owner = User::factory()->create();
    $household = $owner->ownedHouseholds()->sole();
    $member = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    DB::table('sessions')->insert([
        'id' => 'member-session',
        'user_id' => $member->id,
        'payload' => '',
        'last_activity' => now()->timestamp,
    ]);

    $deletedUserIds = app(DeleteHousehold::class)->handle($household);

    expect($deletedUserIds)->toEqualCanonicalizing([$owner->id, $member->id]);
    $this->assertModelMissing($household);
    $this->assertModelMissing($owner);
    $this->assertModelMissing($member);
    $this->assertDatabaseMissing('sessions', ['user_id' => $member->id]);
});

it('keeps an admin who belonged to the household and only removes the membership', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $admin = User::factory()->hasAttached($household)->create(['role' => UserRole::Admin]);

    $deletedUserIds = app(DeleteHousehold::class)->handle($household);

    expect($deletedUserIds)->not->toContain($admin->id);
    $this->assertModelExists($admin);
    expect($admin->fresh()->currentHousehold())->toBeNull();
});

it('leaves other households and their members untouched', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $otherOwner = User::factory()->create();

    app(DeleteHousehold::class)->handle($household);

    $this->assertModelExists($otherOwner);
    $this->assertModelExists($otherOwner->ownedHouseholds()->sole());
});

it('deletes the household\'s categories, subcategories included', function () {
    $household = User::factory()->create()->ownedHouseholds()->sole();
    $food = Category::factory()->for($household)->create();
    $groceries = Category::factory()->childOf($food)->create();

    app(DeleteHousehold::class)->handle($household);

    $this->assertModelMissing($food);
    $this->assertModelMissing($groceries);
});

it('deletes a household whose members have transfers between them', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $partner = User::factory()->hasAttached($household)->create(['role' => UserRole::Member]);
    $transfer = Transfer::factory()->between($partner, $owner)->create();

    app(DeleteHousehold::class)->handle($household);

    $this->assertModelMissing($household);
    $this->assertModelMissing($transfer);
});

it('deletes the appointments of every member, also of an admin who keeps their account', function () {
    $owner = User::factory()->create();
    $household = $owner->currentHousehold();
    $admin = User::factory()->hasAttached($household)->create(['role' => UserRole::Admin]);
    $ownersAppointment = Appointment::factory()->ownedBy($owner)->create();
    $adminsAppointment = Appointment::factory()->ownedBy($admin)->create();
    $otherHouseholdsAppointment = Appointment::factory()->create();

    app(DeleteHousehold::class)->handle($household);

    $this->assertModelMissing($ownersAppointment);
    $this->assertModelMissing($adminsAppointment);
    $this->assertModelExists($admin);
    $this->assertModelExists($otherHouseholdsAppointment);
});
