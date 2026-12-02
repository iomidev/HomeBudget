<?php

namespace App\Http\Requests\Settings;

use App\Models\Household;
use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HouseholdMemberDestroyRequest extends FormRequest
{
    /**
     * Only the owner of the user's current household (or an admin) may remove
     * members, and the household's owner can never be removed.
     *
     * A user who is not a member of the current household is reported as not
     * found, so the route never reveals other households' users.
     */
    public function authorize(): bool
    {
        $household = $this->user()->currentHousehold();

        if ($household === null || ! $this->user()->can('manageMembers', $household)) {
            return false;
        }

        abort_unless($household->members()->whereKey($this->member()->id)->exists(), 404);

        return $household->user_id !== $this->member()->id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * The household the member is removed from; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }

    /**
     * The member to remove, from the {member} route parameter.
     */
    public function member(): User
    {
        $member = $this->route('member');

        return $member instanceof User ? $member : abort(404);
    }
}
