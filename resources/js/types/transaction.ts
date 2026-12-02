import type { CategoryType } from './category';

export type TransactionListItem = {
    id: number;
    date: string;
    amount: number;
    description: string | null;
    member: string;
    category: string;
    parent_category: string | null;
    category_type: CategoryType;
    flagged: boolean;
    can_delete: boolean;
};

export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
};

export type TransactionFilters = {
    month: string;
    member: number | null;
    category: number | null;
};

export type MemberOption = {
    id: number;
    name: string;
};

export type CategoryFilterOption = {
    id: number;
    name: string;
    type: CategoryType;
    children: { id: number; name: string }[];
};

export type TransactionCategoryOption = {
    id: number;
    name: string;
    parent_name: string | null;
    type: CategoryType;
};

export type EditableTransaction = {
    id: number;
    user_id: number;
    category_id: number;
    date: string;
    amount: number;
    description: string | null;
    is_refund: boolean;
};
