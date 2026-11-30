<?php

namespace App\Http\Requests\Settings;

use App\Models\Household;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class HouseholdUpdateRequest extends FormRequest
{
    /**
     * Only the owner of the user's current household (or an admin) may rename it.
     */
    public function authorize(): bool
    {
        $household = $this->user()->currentHousehold();

        return $household !== null && $this->user()->can('update', $household);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * The validated input in the shape the UpdateHousehold action expects.
     *
     * @return array{name: string}
     */
    public function householdData(): array
    {
        return [
            'name' => $this->safe()->string('name')->toString(),
        ];
    }

    /**
     * The household being updated; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
