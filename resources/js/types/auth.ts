export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type UserRole = 'admin' | 'owner' | 'member';

export type Household = {
    id: number;
    /** The owner's user id. */
    user_id: number | null;
    name: string;
    currency: string;
};

export type HouseholdMember = Pick<User, 'id' | 'name' | 'email' | 'role'>;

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
