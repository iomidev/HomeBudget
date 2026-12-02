<?php

namespace App\Http\Controllers;

use App\Actions\Transaction\CreateTransaction;
use App\Actions\Transaction\DeleteTransaction;
use App\Actions\Transaction\UpdateTransaction;
use App\Enums\CategoryType;
use App\Http\Requests\Transaction\TransactionDestroyRequest;
use App\Http\Requests\Transaction\TransactionIndexRequest;
use App\Http\Requests\Transaction\TransactionStoreRequest;
use App\Http\Requests\Transaction\TransactionUpdateRequest;
use App\Models\Category;
use App\Models\Household;
use App\Models\Transaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TransactionController extends Controller
{
    /**
     * List the household's transactions of a month, newest first, optionally
     * for one member or category.
     */
    public function index(TransactionIndexRequest $request): Response
    {
        $household = $request->household();
        $filters = $request->filters();
        $user = $request->user();

        $transactions = Transaction::forHousehold($household)
            ->inMonth($filters['month'])
            ->forMember($filters['user_id'])
            ->inCategory($filters['category_id'])
            ->with(['category.parent', 'user'])
            ->orderByDesc('date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString()
            ->through(fn (Transaction $transaction) => [
                'id' => $transaction->id,
                'date' => $transaction->date->toDateString(),
                'amount' => $transaction->amount,
                'description' => $transaction->description,
                'member' => $transaction->user->name,
                'category' => $transaction->category->name,
                'parent_category' => $transaction->category->parent?->name,
                'category_type' => $transaction->category->type->value,
                'flagged' => $transaction->flagged_at !== null,
                'can_delete' => $user->can('delete', $transaction),
            ]);

        return Inertia::render('transactions/Index', [
            'transactions' => $transactions,
            'filters' => [
                'month' => $filters['month']->format('Y-m'),
                'member' => $filters['user_id'],
                'category' => $filters['category_id'],
            ],
            'members' => $this->memberOptions($household),
            'categories' => $this->categoryOptions($household),
            'currency' => $household->currency,
        ]);
    }

    /**
     * Show the form for recording a transaction.
     */
    public function create(Request $request): Response
    {
        Gate::authorize('create', Transaction::class);

        $household = $request->user()->currentHousehold() ?? abort(403);

        return Inertia::render('transactions/Create', [
            ...$this->formOptions($household),
            'defaults' => [
                'user_id' => $request->user()->id,
                'date' => now()->toDateString(),
            ],
        ]);
    }

    /**
     * Record a transaction.
     */
    public function store(TransactionStoreRequest $request, CreateTransaction $createTransaction): RedirectResponse
    {
        $transaction = $createTransaction->handle($request->household(), $request->user(), $request->transactionData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transaction recorded.')]);

        return to_route('transactions.index', ['month' => $transaction->date->format('Y-m')]);
    }

    /**
     * Show the form for editing a transaction.
     */
    public function edit(Transaction $transaction): Response
    {
        Gate::authorize('update', $transaction);

        $category = $transaction->category;
        $isMoneyIn = $transaction->amount > 0;

        return Inertia::render('transactions/Edit', [
            ...$this->formOptions($transaction->household, $transaction),
            'transaction' => [
                'id' => $transaction->id,
                'user_id' => $transaction->user_id,
                'category_id' => $transaction->category_id,
                'date' => $transaction->date->toDateString(),
                'amount' => abs($transaction->amount),
                'description' => $transaction->description,
                'is_refund' => $isMoneyIn !== ($category->type === CategoryType::Income),
            ],
        ]);
    }

    /**
     * Update a transaction.
     */
    public function update(TransactionUpdateRequest $request, Transaction $transaction, UpdateTransaction $updateTransaction): RedirectResponse
    {
        $updateTransaction->handle($transaction, $request->transactionData());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transaction updated.')]);

        return to_route('transactions.index', ['month' => $transaction->date->format('Y-m')]);
    }

    /**
     * Delete a transaction that is not flagged.
     */
    public function destroy(TransactionDestroyRequest $request, Transaction $transaction, DeleteTransaction $deleteTransaction): RedirectResponse
    {
        $deleteTransaction->handle($transaction);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Transaction deleted.')]);

        return back();
    }

    /**
     * The members and categories the form can choose from: active
     * categories only, plus the edited transaction's current category.
     *
     * @return array{members: array<int, array{id: int, name: string}>, categories: array<int, array{id: int, name: string, parent_name: string|null, type: string}>, currency: string}
     */
    private function formOptions(Household $household, ?Transaction $transaction = null): array
    {
        $categories = Category::forHousehold($household)
            ->where(fn ($query) => $query
                ->whereNull('archived_at')
                ->when($transaction, fn ($query) => $query->orWhere('id', $transaction?->category_id)))
            ->with('parent')
            ->get()
            ->sortBy(fn (Category $category) => [
                $category->parent === null ? $category->name : $category->parent->name,
                $category->parent === null ? 0 : 1,
                $category->name,
            ])
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'parent_name' => $category->parent?->name,
                'type' => $category->type->value,
            ])
            ->values()
            ->all();

        return [
            'members' => $this->memberOptions($household),
            'categories' => $categories,
            'currency' => $household->currency,
        ];
    }

    /**
     * The household's members, alphabetically.
     *
     * @return array<int, array{id: int, name: string}>
     */
    private function memberOptions(Household $household): array
    {
        return $household->members()
            ->orderBy('users.name')
            ->orderBy('users.id')
            ->get(['users.id', 'users.name'])
            ->map(fn ($member) => ['id' => $member->id, 'name' => $member->name])
            ->values()
            ->all();
    }

    /**
     * Main categories with their subcategories for the category filter,
     * archived ones included so older months can still be filtered.
     *
     * @return array<int, array{id: int, name: string, type: string, children: array<int, array{id: int, name: string}>}>
     */
    private function categoryOptions(Household $household): array
    {
        return Category::forHousehold($household)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->orderBy('name')->orderBy('id')])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category) => [
                'id' => $category->id,
                'name' => $category->name,
                'type' => $category->type->value,
                'children' => $category->children
                    ->map(fn (Category $child) => ['id' => $child->id, 'name' => $child->name])
                    ->values()
                    ->all(),
            ])
            ->values()
            ->all();
    }
}
