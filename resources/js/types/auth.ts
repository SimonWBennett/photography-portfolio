export type User = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    created_at: string | null;
    updated_at: string | null;
};

export type AdminUser = User & {
    suspended: boolean;
    canChangeSuspension: boolean;
    canRevokeSessions: boolean;
};

export type PermissionArea =
    | 'users'
    | 'blog-posts'
    | 'pages'
    | 'photo-books'
    | 'images'
    | 'navigation'
    | 'permissions';
export type AccessLevel = 'none' | 'read' | 'full';
export type PermissionAssignments = Record<PermissionArea, AccessLevel>;
export type PermissionAccount = Pick<User, 'id' | 'name'> & {
    permissions: PermissionAssignments;
    editable: boolean;
};
export type Ability = 'access-admin' | `${PermissionArea}.${'read' | 'manage'}`;
export type Auth = {
    abilities: Record<Ability, boolean>;
    user: User | null;
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
