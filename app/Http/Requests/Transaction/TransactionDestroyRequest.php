<?php

namespace App\Http\Requests\Transaction;

use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class TransactionDestroyRequest extends FormRequest
{
    /**
     * Members may delete an unflagged transaction of their household
     * (TransactionPolicy::delete).
     */
    public function authorize(): bool
    {
        return $this->user()->can('delete', $this->transaction());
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
     * The transaction to delete, from the {transaction} route parameter.
     */
    public function transaction(): Transaction
    {
        $transaction = $this->route('transaction');

        return $transaction instanceof Transaction ? $transaction : abort(404);
    }
}
