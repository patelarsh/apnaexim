export interface AuthUser {
  id: string;
  name: string;
  email: string;
  is_platform_staff: boolean;
  mfa_enabled: boolean;
  email_verified: boolean;
}

export interface TenantInfo {
  id: string;
  slug: string;
  status: 'trial' | 'active' | 'grace' | 'expired' | 'suspended';
  name: string;
  default_currency: string;
  is_read_only: boolean;
  active_branch_id: string | null;
}

export interface BranchSummary {
  id: string;
  code: string;
  name: string;
  is_head_office: boolean;
}

export interface SharedProps {
  auth: {
    user: AuthUser | null;
  };
  tenant: TenantInfo | null;
  branches: BranchSummary[];
  notifications: {
    unread_count: number;
  };
  flash: {
    success?: string | null;
    error?: string | null;
  };
  [key: string]: unknown;
}

export interface SubscriptionPlanRow {
  id: string;
  code: string;
  name: string;
  description: string | null;
  monthly_price: string | null;
  annual_price: string | null;
  currency_code: string;
  is_active: boolean;
  is_public: boolean;
}
