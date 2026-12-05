// Roles permitidos dentro de Control Citas.
export type UserRole = 'patient' | 'doctor' | 'admin';

// Información del usuario autenticado.
export type User = {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
};
