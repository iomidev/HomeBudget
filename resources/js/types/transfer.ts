export type TransferListItem = {
    id: number;
    date: string;
    amount: number;
    description: string | null;
    sender: string;
    receiver: string;
};

export type TransferFilters = {
    month: string;
    member: number | null;
};

export type EditableTransfer = {
    id: number;
    from_user_id: number;
    to_user_id: number;
    amount: number;
    date: string;
    description: string | null;
};

export type TransferDefaults = {
    from_user_id: number;
    to_user_id: number | null;
    date: string;
};
