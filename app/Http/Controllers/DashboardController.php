<?php

namespace App\Http\Controllers;

use App\Queries\BudgetVsActual;
use App\Queries\MonthlyIncomeAndSpending;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show this month's income and spending (in total and per member) and
     * budget status. Users without a household see an empty dashboard.
     */
    public function __invoke(Request $request, MonthlyIncomeAndSpending $incomeAndSpending, BudgetVsActual $budgetVsActual): Response
    {
        $household = $request->user()->currentHousehold();
        $month = CarbonImmutable::now()->startOfMonth();

        if ($household === null) {
            return Inertia::render('Dashboard', ['month' => $month->format('Y-m'), 'summary' => null, 'budget' => null]);
        }

        $lines = $budgetVsActual->forMonth($household, $month);

        $overBudget = [];

        foreach ($lines as $line) {
            if ($line['remaining'] !== null && $line['remaining'] < 0) {
                $overBudget[] = ['id' => $line['id'], 'name' => $line['name'], 'over' => -$line['remaining']];
            }

            foreach ($line['children'] as $child) {
                if ($child['remaining'] !== null && $child['remaining'] < 0) {
                    $overBudget[] = ['id' => $child['id'], 'name' => "{$line['name']} › {$child['name']}", 'over' => -$child['remaining']];
                }
            }
        }

        return Inertia::render('Dashboard', [
            'month' => $month->format('Y-m'),
            'currency' => $household->currency,
            'summary' => $incomeAndSpending->forMonth($household, $month),
            'budget' => [
                'totals' => $budgetVsActual->totals($lines),
                'over_budget' => $overBudget,
            ],
        ]);
    }
}
