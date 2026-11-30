<?php

namespace App\Http\Requests\Transaction;

use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransactionFlagRequest extends FormRequest
{
    /**
     * Flagging and unflagging are updates, so any member of the
     * transaction's household may do them (TransactionPolicy::update).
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
        return [];
    }

    /**
     * The transaction to flag or unflag, from the {transaction} route parameter.
     */
    public function transaction(): Transaction
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction ? $transaction : abort(404);
    }
}
