<?php

namespace App\Http\Requests\Transaction;

use App\Concerns\TransactionValidationRules;
use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransactionUpdateRequest extends FormRequest
{
    use TransactionValidationRules;

    /**
     * Members of the transaction's household may update it (TransactionPolicy::update).
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->transaction());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return $this->transactionRules($this->transaction()->household, $this->transaction());
    }

    /**
     * The transaction being updated, from the {transaction} route parameter.
     */
    public function transaction(): Transaction
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction ? $transaction : abort(404);
    }
}
