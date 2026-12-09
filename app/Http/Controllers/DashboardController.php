<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Queries\BudgetVsActual;
use App\Queries\MonthlyIncomeAndSpending;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Days after today whose appointments the dashboard shows.
     */
    private const int UPCOMING_APPOINTMENT_DAYS = 7;

    /**
     * Show this month's income and spending (in total and per member),
     * budget status and the household's appointments of today and the next
     * days. Users without a household see an empty dashboard.
     */
    public function __invoke(Request $request, MonthlyIncomeAndSpending $incomeAndSpending, BudgetVsActual $budgetVsActual): Response
    {
        $household = $request->user()->currentHousehold();
        $month = CarbonImmutable::now()->startOfMonth();

        if ($household === null) {
            return Inertia::render('Dashboard', ['month' => $month->format('Y-m'), 'summary' => null, 'budget' => null, 'appointments' => []]);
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
            'appointments' => Appointment::forHousehold($household)
                ->upcoming(CarbonImmutable::now(), self::UPCOMING_APPOINTMENT_DAYS)
                ->with('user')
                ->orderBy('starts_at')
                ->orderBy('id')
                ->limit(10)
                ->get()
                ->map(fn (Appointment $appointment) => [
                    'id' => $appointment->id,
                    'title' => $appointment->title,
                    'date' => $appointment->starts_at->toDateString(),
                    'all_day' => $appointment->all_day,
                    'start_time' => $appointment->all_day ? null : $appointment->starts_at->format('H:i'),
                    'member' => $appointment->user->name,
                ])
                ->all(),
        ]);
    }
}
