import { useState } from "react";
import { useAnnouncements, useCreateAnnouncement, useUpdateAnnouncement, usePublishAnnouncement, useUnpublishAnnouncement, useDeleteAnnouncement } from "@/hooks/useCommunication";
import { useAuth } from "@/contexts/AuthContext";
import type { Announcement, AnnouncementType, AnnouncementPriority, AnnouncementAudience, StoreAnnouncementRequest } from "@/types/communication";
import { ANNOUNCEMENT_TYPES, ANNOUNCEMENT_PRIORITIES } from "@/types/communication";

const AUDIENCE_OPTIONS: { value: AnnouncementAudience; label: string }[] = [
  { value: "all", label: "Todos os usuários" },
  { value: "roles", label: "Por função (roles)" },
  { value: "branches", label: "Por filial" },
  { value: "class_groups", label: "Por turma" },
];

export function AnnouncementsPage() {
  const { user, hasRole } = useAuth();
  const isAdmin = hasRole("super-admin") || hasRole("admin-institucional") || hasRole("director") || hasRole("secretary");

  const [filters, setFilters] = useState({
    type: "" as AnnouncementType | "",
    priority: "" as AnnouncementPriority | "",
    published: undefined as boolean | undefined,
    per_page: 20,
    page: 1,
  });
  const [showForm, setShowForm] = useState(false);
  const [editingAnnouncement, setEditingAnnouncement] = useState<Announcement | null>(null);
  const [formData, setFormData] = useState<StoreAnnouncementRequest>({
    title: "",
    content: "",
    summary: "",
    type: "general",
    priority: "normal",
    target_audience: "all",
    target_roles: [],
    target_branches: [],
    target_class_groups: [],
    published_at: new Date().toISOString().slice(0, 16),
    expires_at: "",
    is_pinned: false,
    allow_comments: false,
    attachments: [],
  });

  const { data, isLoading, error, refetch } = useAnnouncements(filters);
  const createMutation = useCreateAnnouncement();
  const updateMutation = useUpdateAnnouncement();
  const publishMutation = usePublishAnnouncement();
  const unpublishMutation = useUnpublishAnnouncement();
  const deleteMutation = useDeleteAnnouncement();

  const handleSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    const payload = { ...formData };
    if (!payload.expires_at) delete payload.expires_at;

    if (editingAnnouncement) {
      updateMutation.mutate({ id: editingAnnouncement.id, data: payload }, {
        onSuccess: () => {
          setShowForm(false);
          setEditingAnnouncement(null);
          resetForm();
          refetch();
        },
      });
    } else {
      createMutation.mutate(payload, {
        onSuccess: () => {
          setShowForm(false);
          resetForm();
          refetch();
        },
      });
    }
  };

  const handleEdit = (announcement: Announcement) => {
    setEditingAnnouncement(announcement);
    setFormData({
      title: announcement.title,
      content: announcement.content,
      summary: announcement.summary || "",
      type: announcement.type,
      priority: announcement.priority,
      target_audience: announcement.target_audience,
      target_roles: announcement.target_roles || [],
      target_branches: announcement.target_branches || [],
      target_class_groups: announcement.target_class_groups || [],
      published_at: announcement.published_at ? new Date(announcement.published_at).toISOString().slice(0, 16) : new Date().toISOString().slice(0, 16),
      expires_at: announcement.expires_at ? new Date(announcement.expires_at).toISOString().slice(0, 16) : "",
      is_pinned: announcement.is_pinned,
      allow_comments: announcement.allow_comments,
      attachments: announcement.attachments || [],
    });
    setShowForm(true);
  };

  const handlePublish = (id: string) => {
    publishMutation.mutate(id, { onSuccess: () => refetch() });
  };

  const handleUnpublish = (id: string) => {
    unpublishMutation.mutate(id, { onSuccess: () => refetch() });
  };

  const handleDelete = (id: string) => {
    if (confirm("Tem certeza que deseja excluir este comunicado?")) {
      deleteMutation.mutate(id);
    }
  };

  const resetForm = () => {
    setFormData({
      title: "",
      content: "",
      summary: "",
      type: "general",
      priority: "normal",
      target_audience: "all",
      target_roles: [],
      target_branches: [],
      target_class_groups: [],
      published_at: new Date().toISOString().slice(0, 16),
      expires_at: "",
      is_pinned: false,
      allow_comments: false,
      attachments: [],
    });
  };

  const getTypeLabel = (type: AnnouncementType) => {
    return ANNOUNCEMENT_TYPES.find((t) => t.value === type)?.label || type;
  };

  const getPriorityConfig = (priority: AnnouncementPriority) => {
    return ANNOUNCEMENT_PRIORITIES.find((p) => p.value === priority) || { color: "", label: "" };
  };

  const isPublished = (announcement: Announcement) => {
    if (!announcement.published_at) return false;
    const publishedAt = new Date(announcement.published_at);
    const expiresAt = announcement.expires_at ? new Date(announcement.expires_at) : null;
    const now = new Date();
    return publishedAt <= now && (!expiresAt || expiresAt > now);
  };

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar comunicados</div>;

  const showPagination = data && data.last_page > 1;
  const paginationElement = showPagination ? (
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
  ) : null;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-900">Comunicados</h1>
        {isAdmin && (
          <button
            onClick={() => {
              resetForm();
              setEditingAnnouncement(null);
              setShowForm(true);
            }}
            className="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
          >
            <i className="fas fa-plus mr-2" />
            Novo Comunicado
          </button>
        )}
      </div>

      <div className="mb-6 bg-white rounded-lg shadow p-4">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
            <select
              value={filters.type}
              onChange={(e) => setFilters({ ...filters, type: e.target.value as AnnouncementType | "" })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
              {ANNOUNCEMENT_TYPES.map((t) => (
                <option key={t.value} value={t.value}>{t.label}</option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Prioridade</label>
            <select
              value={filters.priority}
              onChange={(e) => setFilters({ ...filters, priority: e.target.value as AnnouncementPriority | "" })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todas</option>
              {ANNOUNCEMENT_PRIORITIES.map((p) => (
                <option key={p.value} value={p.value}>{p.label}</option>
              ))}
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select
              value={filters.published !== undefined ? String(filters.published) : ""}
              onChange={(e) =>
                setFilters({
                  ...filters,
                  published: e.target.value === "" ? undefined : e.target.value === "true",
                })
              }
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
              <option value="true">Publicados</option>
              <option value="false">Rascunhos/Expirados</option>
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
          <div className="p-8 text-center text-gray-500">Nenhum comunicado encontrado</div>
        ) : (
          <>
            <div className="divide-y divide-gray-200">
              {data?.data.map((announcement) => {
              const published = isPublished(announcement);
              const isAuthor = announcement.author_id === user?.id;
              const canManage = isAdmin || isAuthor;

              return (
                <div key={announcement.id} className="p-4 hover:bg-gray-50">
                  <div className="flex items-start justify-between">
                    <div className="flex-1 min-w-0">
                      <div className="flex items-center justify-between">
                        <h3 className="text-lg font-medium text-gray-900">
                          {announcement.title}
                        </h3>
                        <div className="flex items-center space-x-2">
                          {announcement.is_pinned && (
                            <span className="inline-flex items-center px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                              <i className="fas fa-thumbtack mr-1" />
                              Fixado
                            </span>
                          )}
                          <span
                            className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                              getPriorityConfig(announcement.priority).color
                            }`}
                          >
                            {getPriorityConfig(announcement.priority).label}
                          </span>
                          <span className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                            published ? "bg-green-100 text-green-800" : "bg-gray-100 text-gray-800"
                          }`}>
                            {published ? "Publicado" : "Rascunho"}
                          </span>
                        </div>
                      </div>
                      {announcement.summary && (
                        <p className="mt-1 text-gray-600">{announcement.summary}</p>
                      )}
                      <div className="mt-2 flex items-center text-sm text-gray-500 space-x-4">
                        <span>Tipo: {getTypeLabel(announcement.type)}</span>
                        <span>Público: {AUDIENCE_OPTIONS.find((a) => a.value === announcement.target_audience)?.label || announcement.target_audience}</span>
                        <span>
                          Por: {announcement.author?.name || "N/A"}
                        </span>
                        <span>
                          {new Date(announcement.created_at).toLocaleDateString("pt-BR", {
                            day: "2-digit",
                            month: "2-digit",
                            year: "numeric",
                            hour: "2-digit",
                            minute: "2-digit",
                          })}
                        </span>
                        {announcement.published_at && (
                          <span>
                            Publicado: {new Date(announcement.published_at).toLocaleDateString("pt-BR")}
                          </span>
                        )}
                      </div>
                    </div>
                    {canManage && (
                      <div className="flex items-center space-x-2 ml-4">
                        {!published && (
                          <button
                            onClick={() => handlePublish(announcement.id)}
                            disabled={publishMutation.isPending}
                            className="inline-flex items-center px-3 py-1 text-sm bg-green-600 text-white rounded-md hover:bg-green-700 disabled:opacity-50"
                          >
                            <i className="fas fa-paper-plane mr-1" />
                            Publicar
                          </button>
                        )}
                        {published && (
                          <button
                            onClick={() => handleUnpublish(announcement.id)}
                            disabled={unpublishMutation.isPending}
                            className="inline-flex items-center px-3 py-1 text-sm bg-yellow-600 text-white rounded-md hover:bg-yellow-700 disabled:opacity-50"
                          >
                            <i className="fas fa-archive mr-1" />
                            Despublicar
                          </button>
                        )}
                        <button
                          onClick={() => handleEdit(announcement)}
                          className="inline-flex items-center px-3 py-1 text-sm bg-blue-600 text-white rounded-md hover:bg-blue-700"
                        >
                          <i className="fas fa-edit mr-1" />
                          Editar
                        </button>
                        <button
                          onClick={() => handleDelete(announcement.id)}
                          disabled={deleteMutation.isPending}
                          className="inline-flex items-center px-3 py-1 text-sm bg-red-600 text-white rounded-md hover:bg-red-700 disabled:opacity-50"
                        >
                          <i className="fas fa-trash mr-1" />
                          Excluir
                        </button>
                      </div>
                    )}
                  </div>
                </div>
              );
            })}
          </div>
          {paginationElement ? paginationElement : null}
        </>)}
      </div>

      {showForm && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex min-h-full items-center justify-center p-4">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => { setShowForm(false); resetForm(); setEditingAnnouncement(null); }} />
            <div className="relative bg-white rounded-lg shadow-xl max-w-3xl w-full p-6 max-h-[90vh] overflow-y-auto">
              <div className="flex justify-between items-center mb-4">
                <h2 className="text-xl font-bold">{editingAnnouncement ? "Editar Comunicado" : "Novo Comunicado"}</h2>
                <button onClick={() => { setShowForm(false); resetForm(); setEditingAnnouncement(null); }} className="text-gray-400 hover:text-gray-600">
                  <i className="fas fa-times w-6 h-6" />
                </button>
              </div>
              <form onSubmit={handleSubmit}>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Título *</label>
                  <input
                    type="text"
                    value={formData.title}
                    onChange={(e) => setFormData({ ...formData, title: e.target.value })}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Resumo</label>
                  <textarea
                    value={formData.summary}
                    onChange={(e) => setFormData({ ...formData, summary: e.target.value })}
                    rows={2}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    maxLength={500}
                  />
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Conteúdo *</label>
                  <textarea
                    value={formData.content}
                    onChange={(e) => setFormData({ ...formData, content: e.target.value })}
                    rows={6}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
                    <select
                      value={formData.type}
                      onChange={(e) => setFormData({ ...formData, type: e.target.value as AnnouncementType })}
                      className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                      {ANNOUNCEMENT_TYPES.map((t) => (
                        <option key={t.value} value={t.value}>{t.label}</option>
                      ))}
                    </select>
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">Prioridade</label>
                    <select
                      value={formData.priority}
                      onChange={(e) => setFormData({ ...formData, priority: e.target.value as AnnouncementPriority })}
                      className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    >
                      {ANNOUNCEMENT_PRIORITIES.map((p) => (
                        <option key={p.value} value={p.value}>{p.label}</option>
                      ))}
                    </select>
                  </div>
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Público-alvo</label>
                  <select
                    value={formData.target_audience}
                    onChange={(e) => setFormData({ ...formData, target_audience: e.target.value as AnnouncementAudience })}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                  >
                    {AUDIENCE_OPTIONS.map((a) => (
                      <option key={a.value} value={a.value}>{a.label}</option>
                    ))}
                  </select>
                </div>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">Data de publicação</label>
                    <input
                      type="datetime-local"
                      value={formData.published_at}
                      onChange={(e) => setFormData({ ...formData, published_at: e.target.value })}
                      className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                  </div>
                  <div>
                    <label className="block text-sm font-medium text-gray-700 mb-1">Data de expiração (opcional)</label>
                    <input
                      type="datetime-local"
                      value={formData.expires_at}
                      onChange={(e) => setFormData({ ...formData, expires_at: e.target.value })}
                      className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    />
                  </div>
                </div>
                <div className="flex items-center space-x-4 mb-4">
                  <label className="flex items-center">
                    <input
                      type="checkbox"
                      checked={formData.is_pinned}
                      onChange={(e) => setFormData({ ...formData, is_pinned: e.target.checked })}
                      className="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                    />
                    <span className="ml-2 text-sm text-gray-700">Fixar no topo</span>
                  </label>
                  <label className="flex items-center">
                    <input
                      type="checkbox"
                      checked={formData.allow_comments}
                      onChange={(e) => setFormData({ ...formData, allow_comments: e.target.checked })}
                      className="h-4 w-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500"
                    />
                    <span className="ml-2 text-sm text-gray-700">Permitir comentários</span>
                  </label>
                </div>
                <div className="flex justify-end space-x-3">
                  <button
                    type="button"
                    onClick={() => { setShowForm(false); resetForm(); setEditingAnnouncement(null); }}
                    className="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
                  >
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    disabled={createMutation.isPending || updateMutation.isPending}
                    className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
                  >
                    {createMutation.isPending || updateMutation.isPending ? "Salvando..." : editingAnnouncement ? "Atualizar" : "Criar"}
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
