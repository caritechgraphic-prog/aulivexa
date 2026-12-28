import { useState } from "react";
import { Link } from "react-router-dom";
import { useQueryClient } from "@tanstack/react-query";
import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge, ErrorBox, secondaryButton } from "@/components/resource/ui";
import { formatDateTime } from "@/lib/format";
import { options, PRIORITY } from "@/lib/labels";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";
import type { Notification } from "@/types/communication";

export function NotificationsPage() {
  const queryClient = useQueryClient();
  const [error, setError] = useState<string | null>(null);

  const markAll = async () => {
    setError(null);
    try {
      await api.post("/v1/notifications/mark-all-read");
      await queryClient.invalidateQueries();
    } catch (err) {
      setError(apiError(err));
    }
  };

  return (
    <div className="space-y-6">
      <ErrorBox message={error} />
      <ResourcePage<Notification>
        title="Notificações"
        endpoint="notifications"
        filters={[
          { name: "read", label: "Situação", type: "select", options: options({ false: "Não lidas", true: "Lidas" }) },
          { name: "priority", label: "Prioridade", type: "select", options: options(PRIORITY) },
        ]}
        columns={[
          { header: "Notificação", render: (n) => <><p className={n.read_at ? "" : "font-bold"}>{n.title}</p><p className="text-gray-600">{n.message}</p></> },
          { header: "Prioridade", render: (n) => <Badge value={n.priority} labels={PRIORITY} /> },
          { header: "Data", render: (n) => formatDateTime(n.created_at) },
          { header: "Ligação", render: (n) => (n.action_url?.startsWith("/") ? <Link to={n.action_url} className="text-primary-600 hover:underline">{n.action_label || "Abrir"}</Link> : "-") },
        ]}
        actions={[
          { label: "Marcar como lida", visible: (n) => !n.read_at, url: (n) => `notifications/${n.id}/read` },
          { label: "Excluir", danger: true, method: "delete", url: (n) => `notifications/${n.id}`, confirm: "Excluir esta notificação?" },
        ]}
      />
      <button type="button" onClick={markAll} className={secondaryButton}>Marcar todas como lidas</button>
    </div>
  );
}
