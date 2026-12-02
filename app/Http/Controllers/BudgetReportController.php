<?php

namespace App\Http\Controllers;

use App\Http\Requests\Budget\BudgetIndexRequest;
use App\Queries\BudgetVsActual;
use Inertia\Inertia;
use Inertia\Response;

class BudgetReportController extends Controller
{
    /**
     * Show budgeted, spent and remaining per expense category for a month.
     */
    public function __invoke(BudgetIndexRequest $request, BudgetVsActual $budgetVsActual): Response
    {
        $household = $request->household();
        $month = $request->month();

        $lines = $budgetVsActual->forMonth($household, $month);

        return Inertia::render('budgets/Report', [
            'month' => $month->format('Y-m'),
            'previousMonth' => $month->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $month->addMonthNoOverflow()->format('Y-m'),
            'lines' => $lines,
            'totals' => $budgetVsActual->totals($lines),
            'currency' => $household->currency,
        ]);
    }
}
