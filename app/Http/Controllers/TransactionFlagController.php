<?php

namespace App\Http\Controllers;

use App\Actions\Transaction\FlagTransaction;
use App\Actions\Transaction\UnflagTransaction;
use App\Http\Requests\Transaction\TransactionFlagRequest;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class TransactionFlagController extends Controller
{
    /**
     * Flag a transaction so it can no longer be deleted.
     */
    public function store(TransactionFlagRequest $request, Transaction $transaction, FlagTransaction $flagTransaction): RedirectResponse
    {
        $flagTransaction->handle($transaction);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transaction flagged. It can no longer be deleted.')]);

        return back();
    }

    /**
     * Remove the flag from a transaction.
     */
    public function destroy(TransactionFlagRequest $request, Transaction $transaction, UnflagTransaction $unflagTransaction): RedirectResponse
    {
        $unflagTransaction->handle($transaction);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Flag removed.')]);

        return back();
    }
}
