export type NotificationPriority = 'low' | 'normal' | 'high' | 'urgent';
export type MessageFolder = 'inbox' | 'sent' | 'archived';
export type AnnouncementType = 'general' | 'academic' | 'financial' | 'event' | 'emergency' | 'maintenance';
export type AnnouncementPriority = 'low' | 'normal' | 'high' | 'urgent';
export type AnnouncementAudience = 'all' | 'roles' | 'branches' | 'class_groups';

export interface Notification {
  id: string;
  tenant_id: string;
  user_id: string;
  type: string;
  title: string;
  message: string;
  data?: Record<string, unknown>;
  read_at?: string;
  action_url?: string;
  action_label?: string;
  priority: NotificationPriority;
  channels?: string[];
  sent_at?: string;
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
}

export interface NotificationPaginatedResponse {
  data: Notification[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface NotificationFilters {
  type?: string;
  read?: boolean;
  priority?: NotificationPriority | "";
  per_page?: number;
  page?: number;
}

export interface Message {
  id: string;
  tenant_id: string;
  sender_id: string;
  recipient_id: string;
  subject: string;
  body: string;
  read_at?: string;
  parent_id?: string;
  attachments?: string[];
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  sender?: {
    id: string;
    name: string;
    email: string;
    avatar?: string;
  };
  recipient?: {
    id: string;
    name: string;
    email: string;
    avatar?: string;
  };
  replies?: Message[];
}

export interface MessagePaginatedResponse {
  data: Message[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface MessageFilters {
  folder?: MessageFolder;
  read?: boolean;
  per_page?: number;
  page?: number;
}

export interface StoreMessageRequest {
  recipient_id: string;
  subject: string;
  body: string;
  parent_id?: string;
  attachments?: string[];
}

export interface Announcement {
  id: string;
  tenant_id: string;
  author_id: string;
  title: string;
  content: string;
  summary?: string;
  type: AnnouncementType;
  priority: AnnouncementPriority;
  target_audience: AnnouncementAudience;
  target_roles?: string[];
  target_branches?: string[];
  target_class_groups?: string[];
  published_at?: string;
  expires_at?: string;
  is_pinned: boolean;
  allow_comments: boolean;
  attachments?: string[];
  settings?: Record<string, unknown>;
  created_at: string;
  updated_at: string;
  author?: {
    id: string;
    name: string;
    email: string;
  };
}

export interface AnnouncementPaginatedResponse {
  data: Announcement[];
  current_page: number;
  last_page: number;
  per_page: number;
  total: number;
  from: number;
  to: number;
}

export interface AnnouncementFilters {
  type?: AnnouncementType | "";
  priority?: AnnouncementPriority | "";
  published?: boolean;
  per_page?: number;
  page?: number;
}

export interface StoreAnnouncementRequest {
  title: string;
  content: string;
  summary?: string;
  type?: AnnouncementType;
  priority?: AnnouncementPriority;
  target_audience?: AnnouncementAudience;
  target_roles?: string[];
  target_branches?: string[];
  target_class_groups?: string[];
  published_at?: string;
  expires_at?: string;
  is_pinned?: boolean;
  allow_comments?: boolean;
  attachments?: string[];
}

export const ANNOUNCEMENT_TYPES: { value: AnnouncementType; label: string }[] = [
  { value: 'general', label: 'Geral' },
  { value: 'academic', label: 'Acadêmico' },
  { value: 'financial', label: 'Financeiro' },
  { value: 'event', label: 'Evento' },
  { value: 'emergency', label: 'Emergência' },
  { value: 'maintenance', label: 'Manutenção' },
];

export const ANNOUNCEMENT_PRIORITIES: { value: AnnouncementPriority; label: string; color: string }[] = [
  { value: 'low', label: 'Baixa', color: 'bg-gray-100 text-gray-800' },
  { value: 'normal', label: 'Normal', color: 'bg-blue-100 text-blue-800' },
  { value: 'high', label: 'Alta', color: 'bg-orange-100 text-orange-800' },
  { value: 'urgent', label: 'Urgente', color: 'bg-red-100 text-red-800' },
];

export const NOTIFICATION_PRIORITIES: { value: NotificationPriority; label: string; color: string }[] = [
  { value: 'low', label: 'Baixa', color: 'bg-gray-100 text-gray-800' },
  { value: 'normal', label: 'Normal', color: 'bg-blue-100 text-blue-800' },
  { value: 'high', label: 'Alta', color: 'bg-orange-100 text-orange-800' },
  { value: 'urgent', label: 'Urgente', color: 'bg-red-100 text-red-800' },
];
