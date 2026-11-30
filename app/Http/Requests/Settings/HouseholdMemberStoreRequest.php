<?php

namespace App\Http\Requests\Settings;

use App\Concerns\ProfileValidationRules;
use App\Models\Household;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class HouseholdMemberStoreRequest extends FormRequest
{
    use ProfileValidationRules;

    /**
     * Only the owner of the user's current household (or an admin) may add members.
     */
    public function authorize(): bool
    {
        $household = $this->user()->currentHousehold();

        return $household !== null && $this->user()->can('manageMembers', $household);
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if (config('fortify.lowercase_usernames') && is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower($this->input('email'))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * The email must not belong to any existing user, so a member is always a
     * new account and nobody can be pulled out of another household.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->profileRules();
    }

    /**
     * The validated input in the shape the CreateHouseholdMember action expects.
     *
     * @return array{name: string, email: string}
     */
    public function memberData(): array
    {
        return [
            'name' => $this->safe()->string('name')->toString(),
            'email' => $this->safe()->string('email')->toString(),
        ];
    }

    /**
     * The household the member is added to; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
