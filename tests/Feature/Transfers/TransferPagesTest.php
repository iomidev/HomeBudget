<?php

use App\Enums\UserRole;
use App\Models\Transfer;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 12, 15));
    $this->owner = User::factory()->create(['name' => 'Anna']);
    $this->household = $this->owner->currentHousehold();
    $this->partner = User::factory()->hasAttached($this->household)->create(['name' => 'Ben', 'role' => UserRole::Member]);
});

/**
 * Valid input for a transfer from $from to $to.
 *
 * @return array<string, mixed>
 */
function transferFormInput(User $from, User $to, array $overrides = []): array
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

it('redirects guests to the login page', function (string $routeName) {
    auth()->logout();

    $this->get(route($routeName))->assertRedirect(route('login'));
})->with(['transfers.index', 'transfers.create']);

describe('index', function () {
    it('lists the current month by default, newest first, with sender, receiver and amount', function () {
        $older = Transfer::factory()->between($this->partner, $this->owner)->create(['date' => '2026-12-02', 'amount' => 20000, 'description' => 'Rent share']);
        $newer = Transfer::factory()->between($this->owner, $this->partner)->create(['date' => '2026-12-10']);
        Transfer::factory()->between($this->owner, $this->partner)->create(['date' => '2026-11-30']);

        $this->actingAs($this->owner)
            ->get(route('transfers.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('transfers/Index')
                ->where('filters', ['month' => '2026-12', 'member' => null])
                ->where('members', [['id' => $this->owner->id, 'name' => 'Anna'], ['id' => $this->partner->id, 'name' => 'Ben']])
                ->has('transfers.data', 2)
                ->where('transfers.data.0.id', $newer->id)
                ->where('transfers.data.1', [
                    'id' => $older->id,
                    'date' => '2026-12-02',
                    'amount' => 20000,
                    'description' => 'Rent share',
                    'sender' => 'Ben',
                    'receiver' => 'Anna',
                ]));
    });

    it('filters by month', function () {
        $november = Transfer::factory()->between($this->owner, $this->partner)->create(['date' => '2026-11-30']);
        Transfer::factory()->between($this->owner, $this->partner)->create(['date' => '2026-12-01']);

        $this->actingAs($this->owner)
            ->get(route('transfers.index', ['month' => '2026-11']))
            ->assertInertia(fn (Assert $page) => $page
                ->has('transfers.data', 1)
                ->where('transfers.data.0.id', $november->id));
    });

    it('shows transfers the member sent or received when filtering by member', function () {
        $child = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);
        $sent = Transfer::factory()->between($this->partner, $this->owner)->create(['date' => '2026-12-05']);
        $received = Transfer::factory()->between($this->owner, $this->partner)->create(['date' => '2026-12-04']);
        Transfer::factory()->between($this->owner, $child)->create(['date' => '2026-12-03']);

        $this->actingAs($this->owner)
            ->get(route('transfers.index', ['member' => $this->partner->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('transfers.data', 2)
                ->where('transfers.data.0.id', $sent->id)
                ->where('transfers.data.1.id', $received->id));
    });

    it('never lists transfers of another household and rejects a foreign member filter', function () {
        Transfer::factory()->create(['date' => '2026-12-05']);
        $stranger = User::factory()->create();

        $this->actingAs($this->owner)
            ->get(route('transfers.index'))
            ->assertInertia(fn (Assert $page) => $page->has('transfers.data', 0));

        $this->actingAs($this->owner)
            ->get(route('transfers.index', ['member' => $stranger->id]))
            ->assertSessionHasErrors('member');
    });

    it('returns 403 for a user without a household', function () {
        $user = User::factory()->create();
        $user->households()->detach();

        $this->actingAs($user->fresh())->get(route('transfers.index'))->assertForbidden();
    });
});

describe('create and store', function () {
    it('defaults the form to the current user as sender and another member as receiver', function () {
        $this->actingAs($this->partner)
            ->get(route('transfers.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('transfers/Create')
                ->where('defaults', ['from_user_id' => $this->partner->id, 'to_user_id' => $this->owner->id, 'date' => '2026-12-15'])
                ->where('currency', 'EUR'));
    });

    it('lets any member record a transfer between two others, entered by them', function () {
        $child = User::factory()->hasAttached($this->household)->create(['role' => UserRole::Member]);

        $this->actingAs($child)
            ->post(route('transfers.store'), transferFormInput($this->partner, $this->owner))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('transfers.index', ['month' => '2026-12']));

        $transfer = Transfer::sole();

        expect($transfer->from_user_id)->toBe($this->partner->id)
            ->and($transfer->to_user_id)->toBe($this->owner->id)
            ->and($transfer->created_by)->toBe($child->id)
            ->and($transfer->amount)->toBe(20000);
    });

    it('applies the validation rules', function (Closure $overrides, string $field) {
        $this->actingAs($this->owner)
            ->post(route('transfers.store'), transferFormInput($this->owner, $this->partner, $overrides->call($this)))
            ->assertSessionHasErrors($field);

        expect(Transfer::count())->toBe(0);
    })->with([
        'same person' => [fn () => ['to_user_id' => $this->owner->id], 'to_user_id'],
        'foreign receiver' => [fn () => ['to_user_id' => User::factory()->create()->id], 'to_user_id'],
        'zero amount' => [fn () => ['amount' => 0], 'amount'],
    ]);
});

describe('edit, update and destroy', function () {
    it('shows the transfer in the edit form', function () {
        $transfer = Transfer::factory()->between($this->partner, $this->owner)->create(['amount' => 20000, 'date' => '2026-12-01']);

        $this->actingAs($this->owner)
            ->get(route('transfers.edit', $transfer))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('transfers/Edit')
                ->where('transfer.id', $transfer->id)
                ->where('transfer.from_user_id', $this->partner->id)
                ->where('transfer.amount', 20000));
    });

    it('lets a member update a transfer', function () {
        $transfer = Transfer::factory()->between($this->partner, $this->owner)->create();

        $this->actingAs($this->owner)
            ->patch(route('transfers.update', $transfer), transferFormInput($this->owner, $this->partner, ['amount' => 5000, 'date' => '2026-11-20']))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('transfers.index', ['month' => '2026-11']));

        expect($transfer->fresh()->from_user_id)->toBe($this->owner->id)
            ->and($transfer->fresh()->amount)->toBe(5000);
    });

    it('lets a member delete a transfer', function () {
        $transfer = Transfer::factory()->between($this->partner, $this->owner)->create();

        $this->actingAs($this->owner)
            ->from(route('transfers.index'))
            ->delete(route('transfers.destroy', $transfer))
            ->assertRedirect(route('transfers.index'));

        $this->assertModelMissing($transfer);
    });

    it('returns 403 for editing, updating and deleting a transfer of another household', function () {
        $foreign = Transfer::factory()->create(['amount' => 20000]);

        $this->actingAs($this->owner)->get(route('transfers.edit', $foreign))->assertForbidden();
        $this->actingAs($this->owner)
            ->patch(route('transfers.update', $foreign), transferFormInput($foreign->sender, $foreign->receiver, ['amount' => 1]))
            ->assertForbidden();
        $this->actingAs($this->owner)->delete(route('transfers.destroy', $foreign))->assertForbidden();

        $this->assertModelExists($foreign);
        expect($foreign->fresh()->amount)->toBe(20000);
    });
});
