import { useState, useEffect } from "react";
import { useNotifications, useNotificationUnreadCount, useMarkNotificationAsRead, useMarkAllNotificationsAsRead, useDeleteNotification } from "@/hooks/useCommunication";
import type { Notification, NotificationPriority } from "@/types/communication";
import { NOTIFICATION_PRIORITIES } from "@/types/communication";

const PRIORITY_LABELS: Record<NotificationPriority, string> = {
  low: "Baixa",
  normal: "Normal",
  high: "Alta",
  urgent: "Urgente",
};

export function NotificationsPage() {
  const [filters, setFilters] = useState({
    read: undefined as boolean | undefined,
    priority: "" as NotificationPriority | "",
    per_page: 20,
    page: 1,
  });
  const [selectedIds, setSelectedIds] = useState<string[]>([]);

  const { data, isLoading, error, refetch } = useNotifications(filters);
  const { data: unreadData } = useNotificationUnreadCount();
  const markAsReadMutation = useMarkNotificationAsRead();
  const markAllAsReadMutation = useMarkAllNotificationsAsRead();
  const deleteMutation = useDeleteNotification();

  const handleSelectAll = (checked: boolean) => {
    if (checked) {
      setSelectedIds(data?.data.map((n) => n.id) || []);
    } else {
      setSelectedIds([]);
    }
  };

  const handleSelectOne = (id: string, checked: boolean) => {
    setSelectedIds((prev) =>
      checked ? [...prev, id] : prev.filter((i) => i !== id)
    );
  };

  const handleMarkSelectedAsRead = () => {
    selectedIds.forEach((id) => markAsReadMutation.mutate(id));
    setSelectedIds([]);
  };

  const handleMarkAllAsRead = () => {
    markAllAsReadMutation.mutate();
  };

  const handleDelete = (id: string) => {
    if (confirm("Tem certeza que deseja excluir esta notificação?")) {
      deleteMutation.mutate(id);
    }
  };

  const getPriorityConfig = (priority: NotificationPriority) => {
    return NOTIFICATION_PRIORITIES.find((p) => p.value === priority) || { color: "", label: "" };
  };

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar notificações</div>;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Notificações</h1>
          <p className="text-gray-500">
            {unreadData?.unread_count ?? 0} não lidas
          </p>
        </div>
        <div className="flex items-center space-x-2">
          <button
            onClick={handleMarkAllAsRead}
            disabled={markAllAsReadMutation.isPending || (unreadData?.unread_count ?? 0) === 0}
            className="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors disabled:opacity-50"
          >
            <i className="fas fa-check-double mr-2" />
            Marcar todas como lidas
          </button>
        </div>
      </div>

      <div className="mb-6 bg-white rounded-lg shadow p-4">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select
              value={filters.read !== undefined ? String(filters.read) : ""}
              onChange={(e) =>
                setFilters({
                  ...filters,
                  read: e.target.value === "" ? undefined : e.target.value === "true",
                })
              }
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todas</option>
              <option value="false">Não lidas</option>
              <option value="true">Lidas</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Prioridade</label>
            <select
              value={filters.priority}
              onChange={(e) => setFilters({ ...filters, priority: e.target.value as NotificationPriority | "" })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todas</option>
              <option value="low">Baixa</option>
              <option value="normal">Normal</option>
              <option value="high">Alta</option>
              <option value="urgent">Urgente</option>
            </select>
          </div>
          <div className="flex items-end">
            <button
              onClick={() => refetch()}
              className="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
            >
              <i className="fas fa-filter mr-2" />
              Filtrar
            </button>
          </div>
        </div>
      </div>

      <div className="bg-white rounded-lg shadow overflow-hidden">
        {data?.data.length === 0 ? (
          <div className="p-8 text-center text-gray-500">Nenhuma notificação encontrada</div>
        ) : (
          <>
            {selectedIds.length > 0 && (
              <div className="px-4 py-3 bg-blue-50 border-b border-gray-200 flex items-center justify-between">
                <span className="text-sm text-blue-800">
                  {selectedIds.length} notificação{selectedIds.length > 1 ? "ões" : ""} selecionada{selectedIds.length > 1 ? "s" : ""}
                </span>
                <div className="flex items-center space-x-2">
                  <button
                    onClick={handleMarkSelectedAsRead}
                    disabled={markAsReadMutation.isPending}
                    className="px-3 py-1 text-sm bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
                  >
                    Marcar como lidas
                  </button>
                  <button
                    onClick={() => setSelectedIds([])}
                    className="px-3 py-1 text-sm text-gray-600 hover:text-gray-800"
                  >
                    Limpar seleção
                  </button>
                </div>
              </div>
            )}

            <div className="divide-y divide-gray-200">
              {data?.data.map((notification) => (
                <div
                  key={notification.id}
                  className={`p-4 hover:bg-gray-50 transition-colors ${
                    !notification.read_at ? "bg-blue-50" : ""
                  }`}
                >
                  <div className="flex items-start space-x-3">
                    <input
                      type="checkbox"
                      checked={selectedIds.includes(notification.id)}
                      onChange={(e) => handleSelectOne(notification.id, e.target.checked)}
                      className="mt-1 h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                    />
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center justify-between">
                        <h3 className="text-lg font-medium text-gray-900">
                          {notification.title}
                        </h3>
                        <div className="flex items-center space-x-2">
                          <span
                            className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                              getPriorityConfig(notification.priority).color
                            }`}
                          >
                            {PRIORITY_LABELS[notification.priority]}
                          </span>
                          {notification.action_url && (
                            <a
                              href={notification.action_url}
                              className="text-sm text-blue-600 hover:text-blue-900 underline"
                            >
                              {notification.action_label || "Ver mais"}
                            </a>
                          )}
                        </div>
                      </div>
                      <p className="mt-1 text-gray-600">{notification.message}</p>
                      <div className="mt-2 flex items-center text-sm text-gray-500 space-x-4">
                        <span>{notification.type}</span>
                        <span>
                          {new Date(notification.created_at).toLocaleDateString("pt-BR", {
                            day: "2-digit",
                            month: "2-digit",
                            year: "numeric",
                            hour: "2-digit",
                            minute: "2-digit",
                          })}
                        </span>
                      </div>
                    </div>
                    <div className="flex items-center space-x-2">
                      {!notification.read_at && (
                        <button
                          onClick={() => markAsReadMutation.mutate(notification.id)}
                          disabled={markAsReadMutation.isPending}
                          className="p-2 text-gray-400 hover:text-blue-600 rounded-lg hover:bg-blue-50 transition-colors"
                          title="Marcar como lida"
                        >
                          <i className="fas fa-check w-5 h-5" />
                        </button>
                      )}
                      <button
                        onClick={() => handleDelete(notification.id)}
                        disabled={deleteMutation.isPending}
                        className="p-2 text-gray-400 hover:text-red-600 rounded-lg hover:bg-red-50 transition-colors"
                        title="Excluir"
                      >
                        <i className="fas fa-trash w-5 h-5" />
                      </button>
                    </div>
                  </div>
                </div>
              ))}
            </div>

            {data && data.last_page > 1 && (
              <div className="px-6 py-4 border-t border-gray-200 flex justify-center">
                <nav className="flex items-center space-x-2">
                  <button
                    onClick={() => setFilters({ ...filters, page: filters.page - 1 })}
                    disabled={filters.page === 1}
                    className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
                  >
                    Anterior
                  </button>
                  <span className="px-3 py-1 text-sm text-gray-700">
                    Página {filters.page} de {data.last_page}
                  </span>
                  <button
                    onClick={() => setFilters({ ...filters, page: filters.page + 1 })}
                    disabled={filters.page === data.last_page}
                    className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
                  >
                    Próxima
                  </button>
                </nav>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
}
