export type User = {
    id: number;
    household_id: number;
    role: HouseholdRole;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type HouseholdRole = 'owner' | 'member';

export type Household = {
    id: number;
    name: string;
    currency: string;
};

export type Auth = {
    user: User;
    household: Household | null;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
