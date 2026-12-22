import { useQuery, useMutation, useQueryClient } from "@tanstack/react-query";
import { planService, subscriptionService, invoiceService } from "@/services/subscriptions";
import type {
  SubscriptionFilters,
  StoreSubscriptionRequest,
  CancelSubscriptionRequest,
  ChangePlanRequest,
  InvoiceFilters,
} from "@/types/subscriptions";

// Plan hooks
export function usePlans() {
  return useQuery({
    queryKey: ["plans"],
    queryFn: () => planService.getAll(),
    staleTime: 10 * 60 * 1000,
  });
}

export function usePlan(id: string) {
  return useQuery({
    queryKey: ["plan", id],
    queryFn: () => planService.getById(id),
    enabled: !!id,
  });
}

// Subscription hooks
export function useSubscriptions(filters?: SubscriptionFilters) {
  return useQuery({
    queryKey: ["subscriptions", filters],
    queryFn: () => subscriptionService.getAll(filters),
    staleTime: 5 * 60 * 1000,
  });
}

export function useSubscription(id: string) {
  return useQuery({
    queryKey: ["subscription", id],
    queryFn: () => subscriptionService.getById(id),
    enabled: !!id,
  });
}

export function useMySubscription() {
  return useQuery({
    queryKey: ["my-subscription"],
    queryFn: () => subscriptionService.getMySubscription(),
    staleTime: 5 * 60 * 1000,
  });
}

export function useCreateSubscription() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (data: StoreSubscriptionRequest) => subscriptionService.create(data),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ["subscriptions"] });
    },
  });
}

export function useCancelSubscription() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, data }: { id: string; data: CancelSubscriptionRequest }) =>
      subscriptionService.cancel(id, data),
    onSuccess: (_, { id }) => {
      queryClient.invalidateQueries({ queryKey: ["subscriptions"] });
      queryClient.invalidateQueries({ queryKey: ["subscription", id] });
      queryClient.invalidateQueries({ queryKey: ["my-subscription"] });
    },
  });
}

export function useReactivateSubscription() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => subscriptionService.reactivate(id),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ["subscriptions"] });
      queryClient.invalidateQueries({ queryKey: ["subscription", id] });
      queryClient.invalidateQueries({ queryKey: ["my-subscription"] });
    },
  });
}

export function useChangePlan() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: ({ id, data }: { id: string; data: ChangePlanRequest }) =>
      subscriptionService.changePlan(id, data),
    onSuccess: (_, { id }) => {
      queryClient.invalidateQueries({ queryKey: ["subscriptions"] });
      queryClient.invalidateQueries({ queryKey: ["subscription", id] });
      queryClient.invalidateQueries({ queryKey: ["my-subscription"] });
    },
  });
}

// Invoice hooks
export function useInvoices(filters?: InvoiceFilters) {
  return useQuery({
    queryKey: ["invoices", filters],
    queryFn: () => invoiceService.getAll(filters),
    staleTime: 5 * 60 * 1000,
  });
}

export function useMyInvoices(filters?: InvoiceFilters) {
  return useQuery({
    queryKey: ["my-invoices", filters],
    queryFn: () => invoiceService.getMyInvoices(filters),
    staleTime: 5 * 60 * 1000,
  });
}

export function useInvoice(id: string) {
  return useQuery({
    queryKey: ["invoice", id],
    queryFn: () => invoiceService.getById(id),
    enabled: !!id,
  });
}

export function useMarkInvoiceAsPaid() {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (id: string) => invoiceService.markAsPaid(id),
    onSuccess: (_, id) => {
      queryClient.invalidateQueries({ queryKey: ["invoices"] });
      queryClient.invalidateQueries({ queryKey: ["my-invoices"] });
      queryClient.invalidateQueries({ queryKey: ["invoice", id] });
    },
  });
}
