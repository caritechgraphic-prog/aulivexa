export interface User {
  id: string;
  name: string;
  email: string;
  phone?: string;
  avatar?: string;
  birth_date?: string;
  gender?: 'M' | 'F' | 'O';
  document_type?: string;
  document_number?: string;
  address?: string;
  emergency_contact?: string;
  emergency_phone?: string;
  is_active: boolean;
  tenant_id?: string;
  branch_id?: string;
  last_login_at?: string;
  settings?: Record<string, unknown>;
  roles: string[];
  permissions: string[];
  tenant_ids?: string[];
  tenant?: Tenant;
  branch?: Branch;
}

export interface Tenant {
  id: string;
  name: string;
  slug: string;
  email: string;
  phone?: string;
  address?: string;
  logo?: string;
  settings?: Record<string, unknown>;
  status: 'active' | 'suspended' | 'trial' | 'cancelled';
  trial_ends_at?: string;
  subscription_id?: string;
  created_at: string;
  updated_at: string;
  branches?: Branch[];
  domains?: Domain[];
  academic_years?: AcademicYear[];
}

export interface Branch {
  id: string;
  tenant_id: string;
  name: string;
  slug: string;
  email?: string;
  phone?: string;
  address?: string;
  is_main: boolean;
  settings?: Record<string, unknown>;
  status: 'active' | 'inactive';
  created_at: string;
  updated_at: string;
}

export interface Domain {
  domain: string;
  tenant_id: string;
  created_at: string;
  updated_at: string;
}

export interface AcademicYear {
  id: string;
  tenant_id: string;
  branch_id?: string;
  name: string;
  slug: string;
  start_date: string;
  end_date: string;
  is_current: boolean;
  settings?: Record<string, unknown>;
  status: 'active' | 'inactive' | 'archived';
  created_at: string;
  updated_at: string;
}

export interface Role {
  id: string;
  name: string;
  guard_name: string;
  description?: string;
  is_global: boolean;
  created_at: string;
  updated_at: string;
}

export interface Permission {
  id: string;
  name: string;
  guard_name: string;
  description?: string;
  module?: string;
  created_at: string;
  updated_at: string;
}

export interface Module {
  id: string;
  name: string;
  display_name: string;
  description?: string;
  is_core: boolean;
  is_active: boolean;
  dependencies?: string[];
  sort_order: number;
  created_at: string;
  updated_at: string;
}

export interface TenantModule {
  id: string;
  tenant_id: string;
  module_id: string;
  is_active: boolean;
  settings?: Record<string, unknown>;
  activated_at?: string;
  created_at: string;
  updated_at: string;
  module?: Module;
}

export interface Student {
  id: string;
  tenant_id: string;
  person_id: string;
  enrollment_number: string;
  status: 'active' | 'inactive' | 'graduated' | 'transferred';
  enrollment_date: string;
  graduation_date?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  // Person fields (flattened for compatibility)
  name?: string;
  email?: string;
  phone?: string;
  birth_date?: string;
  gender?: 'M' | 'F' | 'O';
  document_type?: string;
  document_number?: string;
  address?: string;
  avatar?: string;
  // Relations
  person?: {
    id: string;
    name: string;
    email: string;
    phone?: string;
    birth_date?: string;
    gender?: 'M' | 'F' | 'O';
    document_type?: string;
    document_number?: string;
    address?: string;
    avatar?: string;
  };
  branch?: {
    id: string;
    name: string;
    slug: string;
  };
  class_group?: {
    id: string;
    name: string;
    code: string;
  };
  // For finance compatibility
  user?: { name: string; email: string };
}

export interface Teacher {
  id: string;
  tenant_id: string;
  user_id: string;
  employee_number: string;
  hire_date: string;
  qualification: string;
  specialization: string;
  department?: string;
  status: 'active' | 'inactive' | 'on_leave' | 'terminated';
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  user: {
    id: string;
    name: string;
    email: string;
    phone?: string;
    avatar?: string;
  };
  branch?: {
    id: string;
    name: string;
    slug: string;
  };
  subjects?: Array<{
    id: string;
    name: string;
    code: string;
  }>;
}

export interface Expense {
  id: string;
  tenant_id: string;
  branch_id?: string;
  category_id: string;
  name: string;
  description?: string;
  amount: number;
  expense_date: string;
  payment_method: 'cash' | 'card' | 'transfer' | 'pix' | 'check' | 'other';
  supplier?: string;
  document_number?: string;
  status: 'pending' | 'paid' | 'cancelled';
  category?: { id: string; name: string; color: string; icon?: string };
  user?: { id: string; name: string };
  created_at: string;
  updated_at: string;
}

export interface ExpenseCategory {
  id: string;
  tenant_id: string;
  name: string;
  description?: string;
  color: string;
  icon?: string;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface Fee {
  id: string;
  tenant_id: string;
  student_id: string;
  academic_year_id: string;
  name: string;
  description?: string;
  amount: number;
  due_date: string;
  type: 'tuition' | 'registration' | 'material' | 'uniform' | 'transport' | 'other';
  status: 'pending' | 'paid' | 'partial' | 'overdue' | 'cancelled';
  student?: {
    id: string;
    user: { name: string; email: string };
  };
  academicYear?: { id: string; name: string };
  payments?: Payment[];
  created_at: string;
  updated_at: string;
}

export interface Payment {
  id: string;
  tenant_id: string;
  fee_id: string;
  student_id: string;
  user_id: string;
  amount: number;
  payment_date: string;
  method: 'cash' | 'card' | 'transfer' | 'pix' | 'check' | 'other';
  reference?: string;
  notes?: string;
  fee?: Fee;
  student?: { id: string; user: { name: string } };
  user?: { id: string; name: string };
  created_at: string;
  updated_at: string;
}

export interface Invoice {
  id: string;
  tenant_id: string;
  subscription_id?: string;
  student_id?: string;
  invoice_number: string;
  amount: number;
  currency: string;
  status: 'draft' | 'open' | 'paid' | 'void' | 'uncollectible';
  billing_cycle: 'monthly' | 'yearly';
  period_start: string;
  period_end: string;
  due_date: string;
  paid_at?: string;
  pdf_url?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  subscription?: {
    id: string;
    plan?: Plan;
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
  trial_days: number;
  created_at: string;
  updated_at: string;
  formatted_price_monthly?: string;
  formatted_price_yearly?: string;
  yearly_discount_percent?: number;
}

export interface PaginatedResponse<T> {
  data: T[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface ApiError {
  message: string;
  errors?: Record<string, string[]>;
}