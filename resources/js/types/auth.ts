export type User = {
    id: number;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type QcContextLicense = {
    id: number;
    standard: string | null;
    company: { id: number; name: string } | null;
};

export type QcContext = {
    licenses: QcContextLicense[];
    companies: { id: number; name: string }[];
};

export type Auth = {
    user: User;
    roles: string[];
    organisation: { id: number; name: string } | null;
    qcContext: QcContext | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
