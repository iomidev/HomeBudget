<?php

namespace App\Http\Requests\Transfer;

use App\Models\Transfer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransferDestroyRequest extends FormRequest
{
    /**
     * Members of the transfer's household may delete it (TransferPolicy::delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->transfer());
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
     * The transfer to delete, from the {transfer} route parameter.
     */
    public function transfer(): Transfer
    {
        $transfer = $this->route('transfer');

        return $transfer instanceof Transfer ? $transfer : abort(404);
    }
}
