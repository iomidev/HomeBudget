export type CategoryType = 'income' | 'expense';

export type CategoryListItem = {
    id: number;
    name: string;
    type: CategoryType;
    archived: boolean;
    can_delete: boolean;
    can_update: boolean;
};

export type MainCategoryListItem = CategoryListItem & {
    children: CategoryListItem[];
};

export type ParentCategoryOption = {
    id: number;
    name: string;
    type: CategoryType;
};

export type EditableCategory = {
    id: number;
    name: string;
    type: CategoryType;
    parent_id: number | null;
    has_children: boolean;
};
