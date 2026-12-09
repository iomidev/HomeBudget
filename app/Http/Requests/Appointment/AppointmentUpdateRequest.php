<?php

namespace App\Http\Requests\Appointment;

use App\Concerns\AppointmentValidationRules;
use App\Models\Appointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AppointmentUpdateRequest extends FormRequest
{
    use AppointmentValidationRules;

    /**
     * Only the appointment's own user may update it (AppointmentPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->appointment());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->appointmentRules();
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->appointmentMessages();
    }

    /**
     * The appointment being updated, from the {appointment} route parameter.
     */
    public function appointment(): Appointment
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment ? $appointment : abort(404);
    }
}
