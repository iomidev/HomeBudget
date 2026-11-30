<?php

namespace App\Http\Controllers\Settings;

use App\Actions\Household\CreateHouseholdMember;
use App\Actions\Household\RemoveHouseholdMember;
use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\HouseholdMemberDestroyRequest;
use App\Http\Requests\Settings\HouseholdMemberStoreRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class HouseholdMemberController extends Controller
{
    /**
     * Add a member to the user's current household.
     */
    public function store(HouseholdMemberStoreRequest $request, CreateHouseholdMember $createHouseholdMember): RedirectResponse
    {
        $member = $createHouseholdMember->handle($request->household(), $request->memberData());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name was added and will get an email to set their password.', ['name' => $member->name]),
        ]);

        return to_route('household.edit');
    }

    /**
     * Remove a member from the user's current household by deleting their account.
     */
    public function destroy(HouseholdMemberDestroyRequest $request, User $member, RemoveHouseholdMember $removeHouseholdMember): RedirectResponse
    {
        $removeHouseholdMember->handle($request->household(), $member);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __(':name was removed from the household.', ['name' => $member->name]),
        ]);

        return to_route('household.edit');
    }
}
