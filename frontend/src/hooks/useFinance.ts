import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { api } from "@/services/api";
import { PaginatedResponse } from "@/types/core";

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
  user?: { name: string; email: string };
  // Flattened for compatibility
  name?: string;
  email?: string;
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
  status: 'pending' | 'paid' | 'partial' | 'overdue' | 'cancelled' | 'waived';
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

export interface Expense {
  id: string;
  tenant_id: string;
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
  issue_date?: string;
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
  student?: Student;
  is_paid?: boolean;
  is_overdue?: boolean;
  formatted_amount?: string;
  balance?: number;
  subtotal?: number;
  discount_total?: number;
  tax_total?: number;
  total?: number;
  paid_amount?: number;
  items?: InvoiceItem[];
}

export interface InvoiceItem {
  id: string;
  invoice_id: string;
  description: string;
  quantity: number;
  unit_price: number;
  total: number;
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
  billing_cycle?: 'monthly' | 'yearly';
}

export interface FinanceDashboard {
  total_revenue: number;
  total_expenses: number;
  balance: number;
  pending_fees: number;
  overdue_count: number;
}

export interface FeeFormData {
  student_id: string;
  academic_year_id: string;
  name: string;
  description?: string;
  amount: number;
  due_date: string;
  type: 'tuition' | 'registration' | 'material' | 'uniform' | 'transport' | 'other';
  status?: 'pending' | 'paid' | 'partial' | 'overdue' | 'cancelled' | 'waived';
}

export interface PaymentFormData {
  fee_id: string;
  student_id: string;
  amount: number;
  payment_date: string;
  method: 'cash' | 'card' | 'transfer' | 'pix' | 'check' | 'other';
  reference?: string;
  notes?: string;
}

export interface ExpenseFormData {
  category_id: string;
  name: string;
  description?: string;
  amount: number;
  expense_date: string;
  payment_method: 'cash' | 'card' | 'transfer' | 'pix' | 'check' | 'other';
  supplier?: string;
  document_number?: string;
  status?: 'pending' | 'paid' | 'cancelled';
}

export function useFees(params?: {
  page?: number;
  per_page?: number;
  student_id?: string;
  academic_year_id?: string;
  status?: string;
}) {
  return useQuery<PaginatedResponse<Fee>>({
    queryKey: ['fees', params],
    queryFn: async () => {
      const searchParams = new URLSearchParams();
      if (params?.page) searchParams.append('page', params.page.toString());
      if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
      if (params?.student_id) searchParams.append('student_id', params.student_id);
      if (params?.academic_year_id) searchParams.append('academic_year_id', params.academic_year_id);
      if (params?.status) searchParams.append('status', params.status);

      const response = await api.get(`/v1/fees?${searchParams.toString()}`);
      return response.data;
    },
  });
}

export function useCreateFee() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (data: FeeFormData) => {
      const response = await api.post('/v1/fees', data);
      return response.data;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['fees'] });
    },
  });
}

export function usePayments(params?: {
  page?: number;
  per_page?: number;
  student_id?: string;
  fee_id?: string;
  date_from?: string;
  date_to?: string;
  method?: string;
}) {
  return useQuery<PaginatedResponse<Payment>>({
    queryKey: ['payments', params],
    queryFn: async () => {
      const searchParams = new URLSearchParams();
      if (params?.page) searchParams.append('page', params.page.toString());
      if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
      if (params?.student_id) searchParams.append('student_id', params.student_id);
      if (params?.fee_id) searchParams.append('fee_id', params.fee_id);
      if (params?.date_from) searchParams.append('date_from', params.date_from);
      if (params?.date_to) searchParams.append('date_to', params.date_to);
      if (params?.method) searchParams.append('method', params.method);

      const response = await api.get(`/v1/payments?${searchParams.toString()}`);
      return response.data;
    },
  });
}

export function useCreatePayment() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (data: PaymentFormData) => {
      const response = await api.post('/v1/payments', data);
      return response.data;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['payments'] });
      queryClient.invalidateQueries({ queryKey: ['fees'] });
    },
  });
}

export function useExpenses(params?: {
  page?: number;
  per_page?: number;
  category_id?: string;
  date_from?: string;
  date_to?: string;
  status?: string;
}) {
  return useQuery<PaginatedResponse<Expense>>({
    queryKey: ['expenses', params],
    queryFn: async () => {
      const searchParams = new URLSearchParams();
      if (params?.page) searchParams.append('page', params.page.toString());
      if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
      if (params?.category_id) searchParams.append('category_id', params.category_id);
      if (params?.date_from) searchParams.append('date_from', params.date_from);
      if (params?.date_to) searchParams.append('date_to', params.date_to);
      if (params?.status) searchParams.append('status', params.status);

      const response = await api.get(`/v1/expenses?${searchParams.toString()}`);
      return response.data;
    },
  });
}

export function useCreateExpense() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (data: ExpenseFormData) => {
      const response = await api.post('/v1/expenses', data);
      return response.data;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['expenses'] });
    },
  });
}

export function useFinanceDashboard() {
  return useQuery<FinanceDashboard>({
    queryKey: ['finance-dashboard'],
    queryFn: async () => {
      const response = await api.get('/v1/finance/dashboard');
      return response.data;
    },
  });
}

export function useExpenseCategories() {
  return useQuery<ExpenseCategory[]>({
    queryKey: ['expense-categories'],
    queryFn: async () => {
      const response = await api.get('/v1/expense-categories');
      return response.data;
    },
  });
}

export function useInvoices(params?: {
  page?: number;
  per_page?: number;
  status?: string;
  student_id?: string;
}) {
  return useQuery<PaginatedResponse<Invoice>>({
    queryKey: ['invoices', params],
    queryFn: async () => {
      const searchParams = new URLSearchParams();
      if (params?.page) searchParams.append('page', params.page.toString());
      if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
      if (params?.status) searchParams.append('status', params.status);
      if (params?.student_id) searchParams.append('student_id', params.student_id);

      const response = await api.get(`/v1/invoices?${searchParams.toString()}`);
      return response.data;
    },
  });
}

export function useInvoice(id: string) {
  return useQuery<Invoice>({
    queryKey: ['invoice', id],
    queryFn: async () => {
      const response = await api.get(`/v1/invoices/${id}`);
      return response.data;
    },
    enabled: !!id,
  });
}

export function useMarkInvoiceAsPaid() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async (id: string) => {
      const response = await api.post(`/v1/invoices/${id}/pay`);
      return response.data;
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['invoices'] });
    },
  });
}

export function useStudents(params?: {
  page?: number;
  per_page?: number;
  status?: string;
}) {
  return useQuery<PaginatedResponse<Student>>({
    queryKey: ['students', params],
    queryFn: async () => {
      const searchParams = new URLSearchParams();
      if (params?.page) searchParams.append('page', params.page.toString());
      if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
      if (params?.status) searchParams.append('status', params.status);

      const response = await api.get(`/v1/students?${searchParams.toString()}`);
      return response.data;
    },
  });
}