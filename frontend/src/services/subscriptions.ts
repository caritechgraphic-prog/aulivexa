import api from "./api";
import type {
  Plan,
  PlanListResponse,
  Subscription,
  SubscriptionPaginatedResponse,
  SubscriptionFilters,
  StoreSubscriptionRequest,
  CancelSubscriptionRequest,
  ChangePlanRequest,
  Invoice,
  InvoicePaginatedResponse,
  InvoiceFilters,
} from "@/types/subscriptions";

export const planService = {
  async getAll(): Promise<PlanListResponse> {
    const response = await api.get("/v1/plans");
    return response.data;
  },

  async getById(id: string): Promise<Plan> {
    const response = await api.get(`/v1/plans/${id}`);
    return response.data;
  },
};

export const subscriptionService = {
  async getAll(filters?: SubscriptionFilters): Promise<SubscriptionPaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/subscriptions?${params.toString()}`);
    return response.data;
  },

  async getById(id: string): Promise<Subscription> {
    const response = await api.get(`/v1/subscriptions/${id}`);
    return response.data;
  },

  async getMySubscription(): Promise<Subscription> {
    const response = await api.get("/v1/subscription");
    return response.data;
  },

  async create(data: StoreSubscriptionRequest): Promise<Subscription> {
    const response = await api.post("/v1/subscriptions", data);
    return response.data;
  },

  async cancel(id: string, data: CancelSubscriptionRequest = {}): Promise<Subscription> {
    const response = await api.post(`/v1/subscriptions/${id}/cancel`, data);
    return response.data;
  },

  async reactivate(id: string): Promise<Subscription> {
    const response = await api.post(`/v1/subscriptions/${id}/reactivate`);
    return response.data;
  },

  async changePlan(id: string, data: ChangePlanRequest): Promise<Subscription> {
    const response = await api.post(`/v1/subscriptions/${id}/change-plan`, data);
    return response.data;
  },
};

export const invoiceService = {
  async getAll(filters?: InvoiceFilters): Promise<InvoicePaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/invoices?${params.toString()}`);
    return response.data;
  },

  async getMyInvoices(filters?: InvoiceFilters): Promise<InvoicePaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/invoices/my?${params.toString()}`);
    return response.data;
  },

  async getById(id: string): Promise<Invoice> {
    const response = await api.get(`/v1/invoices/${id}`);
    return response.data;
  },

  async markAsPaid(id: string): Promise<Invoice> {
    const response = await api.post(`/v1/invoices/${id}/pay`);
    return response.data;
  },
};

export default { planService, subscriptionService, invoiceService };
