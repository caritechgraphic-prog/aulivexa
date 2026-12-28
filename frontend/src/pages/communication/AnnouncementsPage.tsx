import { useState } from "react";
import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge, Modal } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatDateTime, toLocalInput } from "@/lib/format";
import { options, PRIORITY, ROLES } from "@/lib/labels";
import { sources } from "@/lib/sources";
import { ANNOUNCEMENT_TYPES } from "@/types/communication";

interface Announcement {
  id: string;
  title: string;
  content: string;
  summary?: string;
  type: string;
  priority: string;
  target_audience: string;
  published_at?: string | null;
  is_pinned: boolean;
  author_id: string;
  author?: { name: string };
}

const AUDIENCE = { all: "Todos", roles: "Por papel", branches: "Por filial", class_groups: "Por turma" };
const isPublished = (a: Announcement) => !!a.published_at && new Date(a.published_at) <= new Date();

export function AnnouncementsPage() {
  const { user, hasPermission } = useAuth();
  const [reading, setReading] = useState<Announcement | null>(null);
  const mine = (a: Announcement) => a.author_id === user?.id || hasPermission("communication.manage");
  const manage = { permission: "communication.send", visible: mine };
  return (
    <>
      <ResourcePage<Announcement>
        title="Comunicados"
        endpoint="announcements"
        newLabel="Novo Comunicado"
        can={{ create: "communication.send", edit: "communication.send" }}
        editable={mine}
        filters={[{ name: "priority", label: "Prioridade", type: "select", options: options(PRIORITY) }]}
        fields={[
          { name: "title", label: "Título", required: true, wide: true },
          { name: "content", label: "Conteúdo", type: "textarea", required: true },
          { name: "summary", label: "Resumo", wide: true },
          { name: "type", label: "Tipo", type: "select", options: ANNOUNCEMENT_TYPES, required: true, default: "general" },
          { name: "priority", label: "Prioridade", type: "select", options: options(PRIORITY), required: true, default: "normal" },
          { name: "target_audience", label: "Destinatários", type: "select", options: options(AUDIENCE), required: true, default: "all" },
          { name: "target_roles", label: "Papéis", type: "multiselect", options: options(ROLES).filter((role) => role.value !== "super-admin"), when: (v) => v.target_audience === "roles" },
          { name: "target_branches", label: "Filiais", type: "multiselect", source: sources.branches, when: (v) => v.target_audience === "branches" },
          { name: "target_class_groups", label: "Turmas", type: "multiselect", source: sources.classGroups, when: (v) => v.target_audience === "class_groups" },
          { name: "published_at", label: "Publicar em", type: "datetime", default: toLocalInput(new Date()) },
          { name: "expires_at", label: "Expira em", type: "datetime" },
          { name: "is_pinned", label: "Fixar no topo", type: "checkbox" },
        ]}
        columns={[
          {
            header: "Comunicado",
            render: (a) => (
              <button type="button" onClick={() => setReading(a)} className="text-left">
                <span className="block font-medium text-primary-700 hover:underline">{a.is_pinned && <i className="fas fa-thumbtack mr-2" title="Fixado" />}{a.title}</span>
                <span className="block text-gray-500">{a.summary ?? a.content.slice(0, 80)}</span>
              </button>
            ),
          },
          { header: "Autor", render: (a) => a.author?.name },
          { header: "Destinatários", render: (a) => AUDIENCE[a.target_audience as keyof typeof AUDIENCE] },
          { header: "Prioridade", render: (a) => <Badge value={a.priority} labels={PRIORITY} /> },
          { header: "Publicação", render: (a) => (isPublished(a) ? formatDateTime(a.published_at) : <Badge value={a.published_at ? `Agendado: ${formatDateTime(a.published_at)}` : "Rascunho"} />) },
        ]}
        actions={[
          { ...manage, label: "Publicar", visible: (a) => mine(a) && !isPublished(a), url: (a) => `announcements/${a.id}/publish` },
          { ...manage, label: "Despublicar", visible: (a) => mine(a) && isPublished(a), url: (a) => `announcements/${a.id}/unpublish` },
          { ...manage, label: "Excluir", danger: true, method: "delete", url: (a) => `announcements/${a.id}`, confirm: "Excluir este comunicado?" },
        ]}
      />
      {reading && (
        <Modal title={reading.title} onClose={() => setReading(null)}>
          <p className="text-sm text-gray-500 mb-4">{reading.author?.name} · {formatDateTime(reading.published_at)}</p>
          <p className="whitespace-pre-wrap text-gray-900">{reading.content}</p>
        </Modal>
      )}
    </>
  );
}
