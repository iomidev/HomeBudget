<?php

namespace App\Http\Controllers;

use App\Actions\Budget\CopyBudgetsFromPreviousMonth;
use App\Actions\Budget\SetBudget;
use App\Enums\CategoryType;
use App\Http\Requests\Budget\BudgetCopyRequest;
use App\Http\Requests\Budget\BudgetIndexRequest;
use App\Http\Requests\Budget\BudgetSetRequest;
use App\Models\Budget;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class BudgetController extends Controller
{
    /**
     * Show the budget grid of a month: one row per active expense category,
     * main categories followed by their subcategories.
     */
    public function index(BudgetIndexRequest $request): Response
    {
        $household = $request->household();
        $month = $request->month();

        $amounts = Budget::forHousehold($household)
            ->whereDate('month', $month->toDateString())
            ->pluck('amount', 'category_id');

        $rows = Category::forHousehold($household)
            ->active()
            ->where('type', CategoryType::Expense->value)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->active()->orderBy('name')->orderBy('id')])
            ->orderBy('name')
            ->orderBy('id')
            ->get()
            ->flatMap(fn (Category $category) => [
                ['id' => $category->id, 'name' => $category->name, 'parent_name' => null, 'amount' => $amounts->get($category->id)],
                ...$category->children->map(fn (Category $child) => [
                    'id' => $child->id,
                    'name' => $child->name,
                    'parent_name' => $category->name,
                    'amount' => $amounts->get($child->id),
                ]),
            ])
            ->values();

        $previousMonth = $month->subMonthNoOverflow();

        return Inertia::render('budgets/Index', [
            'month' => $month->format('Y-m'),
            'previousMonth' => $previousMonth->format('Y-m'),
            'rows' => $rows,
            'canCopyFromPreviousMonth' => Budget::forHousehold($household)
                ->whereDate('month', $previousMonth->toDateString())
                ->exists(),
            'currency' => $household->currency,
        ]);
    }

    /**
     * Create, change or remove the budget of one category and month.
     */
    public function update(BudgetSetRequest $request, SetBudget $setBudget): RedirectResponse
    {
        $setBudget->handle($request->household(), $request->category(), $request->month(), $request->amount());

        return back();
    }

    /**
     * Copy last month's budgets into the month, without overwriting.
     */
    public function copy(BudgetCopyRequest $request, CopyBudgetsFromPreviousMonth $copyBudgets): RedirectResponse
    {
        $copied = $copyBudgets->handle($request->household(), $request->month());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => trans_choice('{0} No budgets to copy.|{1} 1 budget copied.|[2,*] :count budgets copied.', $copied, ['count' => $copied]),
        ]);

        return back();
    }
}
