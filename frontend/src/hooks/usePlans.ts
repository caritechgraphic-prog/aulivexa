 import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
 import { api } from "@/services/api";
 import { PaginatedResponse } from "@/types/core";
 
 export interface Plan {
   id: string;
   name: string;
   slug: string;
   description?: string;
   price_monthly: number;
   price_yearly: number;
   currency: string;
   max_students: number;
   max_teachers: number;
   max_branches: number;
   max_storage_gb: number;
   features: string[];
   modules_included: string[];
   is_active: boolean;
   is_popular: boolean;
   sort_order: number;
   trial_days: number;
   created_at: string;
   updated_at: string;
 }
 
 export interface Subscription {
   id: string;
   tenant_id: string;
   plan_id: string;
   plan?: Plan;
   status: 'trial' | 'active' | 'past_due' | 'cancelled' | 'expired' | 'suspended';
   billing_cycle: 'monthly' | 'yearly';
   trial_ends_at?: string;
   starts_at: string;
   ends_at?: string;
   cancelled_at?: string;
   current_period_start: string;
   current_period_end: string;
   auto_renew: boolean;
   payment_method?: string;
   tenant?: { id: string; name: string; slug: string };
   created_at: string;
   updated_at: string;
 }
 
 export interface Invoice {
   id: string;
   subscription_id: string;
   invoice_number: string;
   amount: number;
   currency: string;
   status: 'draft' | 'pending' | 'paid' | 'failed' | 'refunded' | 'cancelled';
   issue_date: string;
   due_date: string;
   paid_at?: string;
   payment_method?: string;
   description?: string;
   items: InvoiceItem[];
   created_at: string;
   updated_at: string;
 }
 
 export interface InvoiceItem {
   id: string;
   invoice_id: string;
   description: string;
   quantity: number;
   unit_price: number;
   total: number;
 }
 
 // Plans (public)
 export function usePlans() {
   return useQuery<Plan[]>({
     queryKey: ['plans'],
     queryFn: async () => {
       const response = await api.get('/v1/plans');
       return response.data;
     },
   });
 }
 
 export function usePlan(id: string) {
   return useQuery<Plan>({
     queryKey: ['plan', id],
     queryFn: async () => {
       const response = await api.get(`/v1/plans/${id}`);
       return response.data;
     },
     enabled: !!id,
   });
 }
 
 // Admin only
 export function useAdminPlans(params?: { page?: number; per_page?: number; is_active?: boolean }) {
   return useQuery<PaginatedResponse<Plan>>({
     queryKey: ['admin-plans', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.is_active !== undefined) searchParams.append('is_active', params.is_active.toString());
       const response = await api.get(`/v1/plans?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useCreatePlan() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: Partial<Plan>) => {
       const response = await api.post('/v1/plans', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-plans'] }),
   });
 }
 
 export function useUpdatePlan() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ id, data }: { id: string; data: Partial<Plan> }) => {
       const response = await api.put(`/v1/plans/${id}`, data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-plans'] }),
   });
 }
 
 export function useDeletePlan() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (id: string) => {
       await api.delete(`/v1/plans/${id}`);
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-plans'] }),
   });
 }
 
 // Subscriptions
 export function useMySubscription() {
   return useQuery<Subscription | null>({
     queryKey: ['my-subscription'],
     queryFn: async () => {
       const response = await api.get('/v1/subscription');
       return response.data;
     },
   });
 }
 
 export function useSubscriptions(params?: {
   page?: number;
   per_page?: number;
   status?: string;
   tenant_id?: string;
 }) {
   return useQuery<PaginatedResponse<Subscription>>({
     queryKey: ['subscriptions', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.status) searchParams.append('status', params.status);
       if (params?.tenant_id) searchParams.append('tenant_id', params.tenant_id);
       const response = await api.get(`/v1/subscriptions?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useSubscription(id: string) {
   return useQuery<Subscription>({
     queryKey: ['subscription', id],
     queryFn: async () => {
       const response = await api.get(`/v1/subscriptions/${id}`);
       return response.data;
     },
     enabled: !!id,
   });
 }
 
 export function useCreateSubscription() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (data: { plan_id: string; billing_cycle: 'monthly' | 'yearly'; payment_method?: string }) => {
       const response = await api.post('/v1/subscriptions', data);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['subscriptions', 'my-subscription'] }),
   });
 }
 
 export function useCancelSubscription() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (id: string) => {
       const response = await api.post(`/v1/subscriptions/${id}/cancel`);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['subscriptions', 'my-subscription'] }),
   });
 }
 
 export function useReactivateSubscription() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (id: string) => {
       const response = await api.post(`/v1/subscriptions/${id}/reactivate`);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['subscriptions', 'my-subscription'] }),
   });
 }
 
 export function useChangePlan() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async ({ id, plan_id }: { id: string; plan_id: string }) => {
       const response = await api.post(`/v1/subscriptions/${id}/change-plan`, { plan_id });
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['subscriptions', 'my-subscription'] }),
   });
 }
 
 // Invoices
 export function useMyInvoices(params?: { page?: number; per_page?: number; status?: string }) {
   return useQuery<PaginatedResponse<Invoice>>({
     queryKey: ['my-invoices', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.status) searchParams.append('status', params.status);
       const response = await api.get(`/v1/invoices/my?${searchParams.toString()}`);
       return response.data;
     },
   });
 }
 
 export function useInvoices(params?: { page?: number; per_page?: number; status?: string }) {
   return useQuery<PaginatedResponse<Invoice>>({
     queryKey: ['invoices', params],
     queryFn: async () => {
       const searchParams = new URLSearchParams();
       if (params?.page) searchParams.append('page', params.page.toString());
       if (params?.per_page) searchParams.append('per_page', params.per_page.toString());
       if (params?.status) searchParams.append('status', params.status);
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
 
 export function usePayInvoice() {
   const queryClient = useQueryClient();
   return useMutation({
     mutationFn: async (id: string) => {
       const response = await api.post(`/v1/invoices/${id}/pay`);
       return response.data;
     },
     onSuccess: () => queryClient.invalidateQueries({ queryKey: ['invoices', 'my-invoices'] }),
   });
 }
