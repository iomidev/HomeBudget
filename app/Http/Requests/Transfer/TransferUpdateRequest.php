<?php

namespace App\Http\Requests\Transfer;

use App\Concerns\TransferValidationRules;
use App\Models\Transfer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransferUpdateRequest extends FormRequest
{
    use TransferValidationRules;

    /**
     * Members of the transfer's household may update it (TransferPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->transfer());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->transferRules($this->transfer()->household);
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->transferMessages();
    }

    /**
     * The transfer being updated, from the {transfer} route parameter.
     */
    public function transfer(): Transfer
    {
        $transfer = $this->route('transfer');

        return $transfer instanceof Transfer ? $transfer : abort(404);
    }
}
