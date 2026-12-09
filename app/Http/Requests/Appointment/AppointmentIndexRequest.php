<?php

namespace App\Http\Requests\Appointment;

use App\Models\Appointment;
use App\Models\Household;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AppointmentIndexRequest extends FormRequest
{
    /**
     * A user with a household may list its appointments (AppointmentPolicy::viewAny).
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Appointment::class)
            && $this->user()->currentHousehold() !== null;
    }

    /**
     * Filters arrive in the query string. The member must belong to the
     * user's household.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'month' => ['nullable', 'date_format:Y-m'],
            'member' => [
                'nullable',
                'integer',
                Rule::exists('household_user', 'user_id')->where('household_id', $this->household()->id),
            ],
        ];
    }

    /**
     * The validated filters; the month defaults to the current one.
     *
     * @return array{month: CarbonImmutable, user_id: int|null}
     */
    public function filters(): array
    {
        $validated = $this->safe();

        $month = $validated->filled('month')
            ? CarbonImmutable::createFromFormat('!Y-m', $validated->string('month')->toString())
            : null;

        return [
            'month' => ($month ?: CarbonImmutable::now())->startOfMonth(),
            'user_id' => $validated->filled('member') ? $validated->integer('member') : null,
        ];
    }

    /**
     * The household whose appointments are listed; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
