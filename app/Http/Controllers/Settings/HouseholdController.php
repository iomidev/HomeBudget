<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Household\DeleteHousehold;
use App\Actions\Household\UpdateHousehold;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\HouseholdDestroyRequest;
use App\Http\Requests\Settings\HouseholdUpdateRequest;
use App\Models\Household;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class HouseholdController extends Controller
{
    /**
     * Show the household settings page: its name and members.
     */
    public function edit(Request $request): Response
    {
        $household = $request->user()->currentHousehold();

        abort_if($household === null, 404);

        Gate::authorize('view', $household);

        return Inertia::render('settings/Household', [
            'household' => $household->only(['id', 'user_id', 'name', 'currency']),
            'members' => $household->members()
                ->orderBy('users.name')
                ->orderBy('users.id')
                ->get(['users.id', 'users.name', 'users.email', 'users.role'])
                ->map(fn ($member) => $member->only(['id', 'name', 'email', 'role'])),
            'canUpdate' => $request->user()->can('update', $household),
            'canManageMembers' => $request->user()->can('manageMembers', $household),
            'canDelete' => $request->user()->can('delete', $household),
        ]);
    }

    /**
     * Rename the user's current household.
     */
    public function update(HouseholdUpdateRequest $request, UpdateHousehold $updateHousehold): RedirectResponse
    {
        $updateHousehold->handle($request->household(), $request->householdData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Household updated.')]);

        return to_route('household.edit');
    }

    /**
     * Delete a household and its members' accounts.
     *
     * When the acting user's own account was deleted with it, they are
     * logged out like after deleting their profile.
     */
    public function destroy(HouseholdDestroyRequest $request, Household $household, DeleteHousehold $deleteHousehold): RedirectResponse
    {
        $actingUserId = $request->user()->id;

        $deletedUserIds = $deleteHousehold->handle($household);

        if (in_array($actingUserId, $deletedUserIds, true)) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } else {
            Inertia::flash('toast', ['type' => 'success', 'message' => __('Household deleted.')]);
        }

        return redirect('/');
    }
}
