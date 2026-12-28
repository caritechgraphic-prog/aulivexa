export type SubscriptionStatus = 'active' | 'trialing' | 'past_due' | 'cancelled' | 'expired' | 'incomplete';
export type BillingCycle = 'monthly' | 'yearly';
export type InvoiceStatus = 'draft' | 'open' | 'paid' | 'void' | 'uncollectible';

export interface Plan {
  id: string;
  name: string;
  slug: string;
  description?: string;
  price_monthly: number;
  price_yearly: number;
  currency: string;
  max_students?: number;
  max_teachers?: number;
  max_branches?: number;
  max_storage_gb?: number;
  features?: string[];
  is_active: boolean;
  is_popular: boolean;
  sort_order: number;
  billing_cycle?: 'monthly' | 'yearly';
  stripe_price_id_monthly?: string;
  stripe_price_id_yearly?: string;
  paddle_price_id_monthly?: string;
  paddle_price_id_yearly?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  formatted_price_monthly?: string;
  formatted_price_yearly?: string;
  yearly_discount_percent?: number;
}

export interface PlanListResponse {
  data: Plan[];
}

export interface Subscription {
  id: string;
  tenant_id: string;
  plan_id: string;
  status: SubscriptionStatus;
  billing_cycle: BillingCycle;
  current_period_start?: string;
  current_period_end?: string;
  trial_ends_at?: string;
  cancelled_at?: string;
  cancel_at_period_end: boolean;
  quantity: number;
  metadata?: Record<string, unknown>;
  stripe_subscription_id?: string;
  stripe_customer_id?: string;
  paddle_subscription_id?: string;
  paddle_customer_id?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  tenant?: {
    id: string;
    name: string;
    slug: string;
  };
  plan?: Plan;
  invoices?: Invoice[];
  is_active?: boolean;
  is_on_trial?: boolean;
  is_cancelled?: boolean;
  is_past_due?: boolean;
  days_until_renewal?: number;
  current_price?: number;
}

export interface SubscriptionPaginatedResponse {
  data: Subscription[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface SubscriptionFilters {
  status?: SubscriptionStatus | "";
  plan_id?: string;
  per_page?: number;
  page?: number;
}

export interface StoreSubscriptionRequest {
  tenant_id: string;
  plan_id: string;
  billing_cycle: BillingCycle;
  trial_days?: number;
  quantity?: number;
}

export interface CancelSubscriptionRequest {
  at_period_end?: boolean;
}

export interface ChangePlanRequest {
  plan_id: string;
  billing_cycle?: BillingCycle;
  prorate?: boolean;
}

export interface Invoice {
  id: string;
  tenant_id: string;
  subscription_id: string;
  invoice_number: string;
  status: InvoiceStatus;
  amount: number;
  currency: string;
  billing_cycle: BillingCycle;
  period_start: string;
  period_end: string;
  due_date: string;
  paid_at?: string;
  pdf_url?: string;
  stripe_invoice_id?: string;
  paddle_transaction_id?: string;
  metadata?: Record<string, unknown>;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  subscription?: {
    id: string;
    plan?: Plan;
    tenant?: { id: string; name: string };
  };
  tenant?: {
    id: string;
    name: string;
    slug: string;
  };
  is_paid?: boolean;
  is_overdue?: boolean;
  formatted_amount?: string;
}

export interface InvoicePaginatedResponse {
  data: Invoice[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface InvoiceFilters {
  status?: InvoiceStatus | "";
  subscription_id?: string;
  per_page?: number;
  page?: number;
}

export const SUBSCRIPTION_STATUS_LABELS: Record<SubscriptionStatus, string> = {
  active: 'Ativa',
  trialing: 'Em teste',
  past_due: 'Atrasada',
  cancelled: 'Cancelada',
  expired: 'Expirada',
  incomplete: 'Incompleta',
};

export const SUBSCRIPTION_STATUS_COLORS: Record<SubscriptionStatus, string> = {
  active: 'bg-green-100 text-green-800',
  trialing: 'bg-blue-100 text-blue-800',
  past_due: 'bg-orange-100 text-orange-800',
  cancelled: 'bg-red-100 text-red-800',
  expired: 'bg-gray-100 text-gray-800',
  incomplete: 'bg-yellow-100 text-yellow-800',
};

export const INVOICE_STATUS_LABELS: Record<InvoiceStatus, string> = {
  draft: 'Rascunho',
  open: 'Aberta',
  paid: 'Paga',
  void: 'Anulada',
  uncollectible: 'Não cobrável',
};

export const INVOICE_STATUS_COLORS: Record<InvoiceStatus, string> = {
  draft: 'bg-gray-100 text-gray-800',
  open: 'bg-blue-100 text-blue-800',
  paid: 'bg-green-100 text-green-800',
  void: 'bg-red-100 text-red-800',
  uncollectible: 'bg-orange-100 text-orange-800',
};
