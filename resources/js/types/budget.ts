export type BudgetRow = {
    id: number;
    name: string;
    parent_name: string | null;
    amount: number | null;
};

export type BudgetReportLine = {
    id: number;
    name: string;
    archived: boolean;
    budget: number | null;
    spent: number;
    remaining: number | null;
};

export type BudgetReportMainLine = BudgetReportLine & {
    spent_total: number;
    children: BudgetReportLine[];
};

export type BudgetReportTotals = {
    budgeted: number;
    spent: number;
    remaining: number;
};
