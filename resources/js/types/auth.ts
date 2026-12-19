export type UserRole =
    | 'administrator'
    | 'team_leader_pengadaan'
    | 'team_leader_icc'
    | 'pic_perencana'
    | 'pic_pelaksana'
    | 'direksi_pekerjaan'
    | 'pengusul'
    | 'keuangan'
    | 'anggaran'
    | 'manager'
    | 'manager_ul'
    | 'pengusul_ul'
    | 'pemantau_ul';

export type User = {
    id: number;
    name: string;
    nid: string | null;
    email: string | null;
    role: UserRole;
    role_label: string;
    position: string | null;
    is_active: boolean;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type AuthPermissions = {
    manageMasterData: boolean;
    manageUsers: boolean;
    viewAllProcurements: boolean;
    createProcurement: boolean;
    /** May only propose work; the create screen is the proposal form. */
    proposeOnly: boolean;
    assignPic: boolean;
    manageVendorAssessments: boolean;
    requestCoa?: boolean;
    manageCoaRequests?: boolean;
    /** Opens the Cash Card menu. */
    cashCards?: boolean;
    /** Manager UL / pengusul UL: the Cash Card menu is all they get. */
    cashCardOnly?: boolean;
    /** Pemantau UL: read-only UL monitoring is all they get. */
    ulMonitorOnly?: boolean;
    /** Opens the read-only Daftar Pengadaan UL monitoring pages (Manager UL & Pemantau UL). */
    ulMonitoring?: boolean;
    /** Which menus are visible, as set on the Hak Akses screen. */
    menus: {
        proposals: boolean;
        planning: boolean;
        execution: boolean;
        handover: boolean;
        finance: boolean;
        approvals: boolean;
        documents: boolean;
        monitoring: boolean;
        reports: boolean;
        'public-monitoring': boolean;
        'budget-plans': boolean;
        'coa-requests': boolean;
    };
};

export type Auth = {
    user: User;
    permissions: AuthPermissions;
};

/* @chisel-passkeys */
export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};
/* @end-chisel-passkeys */

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
