import api from "./api";
import type {
  Notification,
  NotificationPaginatedResponse,
  NotificationFilters,
  Message,
  MessagePaginatedResponse,
  MessageFilters,
  StoreMessageRequest,
  Announcement,
  AnnouncementPaginatedResponse,
  AnnouncementFilters,
  StoreAnnouncementRequest,
} from "@/types/communication";

export const notificationService = {
  async getAll(filters?: NotificationFilters): Promise<NotificationPaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/notifications?${params.toString()}`);
    return response.data;
  },

  async getById(id: string): Promise<Notification> {
    const response = await api.get(`/v1/notifications/${id}`);
    return response.data;
  },

  async markAsRead(id: string): Promise<Notification> {
    const response = await api.post(`/v1/notifications/${id}/read`);
    return response.data;
  },

  async markAllAsRead(): Promise<{ message: string }> {
    const response = await api.post("/v1/notifications/mark-all-read");
    return response.data;
  },

  async getUnreadCount(): Promise<{ unread_count: number }> {
    const response = await api.get("/v1/notifications/unread-count");
    return response.data;
  },

  async delete(id: string): Promise<void> {
    await api.delete(`/v1/notifications/${id}`);
  },
};

export const messageService = {
  async getAll(filters?: MessageFilters): Promise<MessagePaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/messages?${params.toString()}`);
    return response.data;
  },

  async getById(id: string): Promise<Message> {
    const response = await api.get(`/v1/messages/${id}`);
    return response.data;
  },

  async create(data: StoreMessageRequest): Promise<Message> {
    const response = await api.post("/v1/messages", data);
    return response.data;
  },

  async update(id: string, data: Partial<StoreMessageRequest>): Promise<Message> {
    const response = await api.put(`/v1/messages/${id}`, data);
    return response.data;
  },

  async markAsRead(id: string): Promise<Message> {
    const response = await api.post(`/v1/messages/${id}/read`);
    return response.data;
  },

  async getUnreadCount(): Promise<{ unread_count: number }> {
    const response = await api.get("/v1/messages/unread-count");
    return response.data;
  },

  async delete(id: string): Promise<void> {
    await api.delete(`/v1/messages/${id}`);
  },
};

export const announcementService = {
  async getAll(filters?: AnnouncementFilters): Promise<AnnouncementPaginatedResponse> {
    const params = new URLSearchParams();
    if (filters) {
      Object.entries(filters).forEach(([key, value]) => {
        if (value !== undefined && value !== null) {
          params.append(key, String(value));
        }
      });
    }
    const response = await api.get(`/v1/announcements?${params.toString()}`);
    return response.data;
  },

  async getById(id: string): Promise<Announcement> {
    const response = await api.get(`/v1/announcements/${id}`);
    return response.data;
  },

  async create(data: StoreAnnouncementRequest): Promise<Announcement> {
    const response = await api.post("/v1/announcements", data);
    return response.data;
  },

  async update(id: string, data: Partial<StoreAnnouncementRequest>): Promise<Announcement> {
    const response = await api.put(`/v1/announcements/${id}`, data);
    return response.data;
  },

  async publish(id: string): Promise<Announcement> {
    const response = await api.post(`/v1/announcements/${id}/publish`);
    return response.data;
  },

  async unpublish(id: string): Promise<Announcement> {
    const response = await api.post(`/v1/announcements/${id}/unpublish`);
    return response.data;
  },

  async delete(id: string): Promise<void> {
    await api.delete(`/v1/announcements/${id}`);
  },
};

export default { notificationService, messageService, announcementService };
