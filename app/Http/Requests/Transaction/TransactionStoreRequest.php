<?php

namespace App\Http\Requests\Transaction;

use App\Concerns\TransactionValidationRules;
use App\Models\Household;
use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransactionStoreRequest extends FormRequest
{
    use TransactionValidationRules;

    /**
     * A user with a household may record transactions in it (TransactionPolicy::create).
     */
    public function authorize(): bool
    {
        return $this->user()->currentHousehold() !== null
            && $this->user()->can('create', Transaction::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->transactionRules($this->household());
    }

    /**
     * The household the transaction is recorded in; authorize() guarantees it exists.
     */
    public function household(): Household
    {
        return $this->user()->currentHousehold() ?? abort(403);
    }
}
