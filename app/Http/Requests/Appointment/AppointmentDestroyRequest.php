<?php

namespace App\Http\Requests\Appointment;

use App\Models\Appointment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AppointmentDestroyRequest extends FormRequest
{
    /**
     * Only the appointment's own user may delete it (AppointmentPolicy::delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->appointment());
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
     * The appointment to delete, from the {appointment} route parameter.
     */
    public function appointment(): Appointment
    {
        $appointment = $this->route('appointment');

        return $appointment instanceof Appointment ? $appointment : abort(404);
    }
}
