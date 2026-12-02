<?php

namespace App\Http\Requests\Transfer;

use App\Concerns\TransferValidationRules;
use App\Models\Household;
use App\Models\Transfer;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransferStoreRequest extends FormRequest
{
    use TransferValidationRules;

    /**
     * A user with a household may record transfers in it (TransferPolicy::create).
     */
    public function authorize(): bool
    {
        return $this->user()->currentHousehold() !== null
            && $this->user()->can('create', Transfer::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->transferRules($this->household());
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
     * The household the transfer is recorded in; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
