export interface AuthUser {
  id: string;
  name: string;
  email: string;
  is_platform_staff: boolean;
  mfa_enabled: boolean;
  email_verified: boolean;
  workspace_mode?: 'essential' | 'business' | 'enterprise';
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

export interface UserTenantSummary {
  tenant_id: string;
  slug: string;
  legal_name: string | null;
  trade_name: string | null;
  status: string;
}

export interface SharedProps {
  auth: {
    user: AuthUser | null;
  };
  tenant: TenantInfo | null;
  branches: BranchSummary[];
  user_tenants: UserTenantSummary[];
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
