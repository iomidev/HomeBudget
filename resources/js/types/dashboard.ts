import type { BudgetReportTotals } from './budget';

export type MemberSummary = {
    id: number;
    name: string;
    income: number;
    spending: number;
};

export type MonthSummary = {
    income: number;
    spending: number;
    net: number;
    members: MemberSummary[];
};

export type DashboardBudget = {
    totals: BudgetReportTotals;
    over_budget: { id: number; name: string; over: number }[];
};
