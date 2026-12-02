<?php

namespace App\Http\Requests\Settings;

use App\Concerns\PasswordValidationRules;
use App\Models\Household;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HouseholdDestroyRequest extends FormRequest
{
    use PasswordValidationRules;

    /**
     * Only the household's owner or an admin may delete it (HouseholdPolicy::delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->household());
    }

    /**
     * The user must confirm with their current password.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'password' => $this->currentPasswordRules(),
        ];
    }

    /**
     * The household to delete, from the {household} route parameter.
     */
    public function household(): Household
    {
        $household = $this->route('household');

        return $household instanceof Household ? $household : abort(404);
    }
}
