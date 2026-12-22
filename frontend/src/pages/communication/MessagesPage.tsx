import { useState, useEffect } from "react";
import { useMessages, useMessageUnreadCount, useCreateMessage, useMarkMessageAsRead, useDeleteMessage } from "@/hooks/useCommunication";
import type { Message, MessageFolder, StoreMessageRequest } from "@/types/communication";
import { useAuth } from "@/contexts/AuthContext";

const FOLDERS: { value: MessageFolder; label: string; icon: string }[] = [
  { value: "inbox", label: "Entrada", icon: "fas fa-inbox" },
  { value: "sent", label: "Enviadas", icon: "fas fa-paper-plane" },
  { value: "archived", label: "Arquivadas", icon: "fas fa-archive" },
];

export function MessagesPage() {
  const { user } = useAuth();
  const [activeFolder, setActiveFolder] = useState<MessageFolder>("inbox");
  const [showCompose, setShowCompose] = useState(false);
  const [composeForm, setComposeForm] = useState<StoreMessageRequest>({
    recipient_id: "",
    subject: "",
    body: "",
  });
  const [selectedMessage, setSelectedMessage] = useState<Message | null>(null);
  const [replyForm, setReplyForm] = useState<StoreMessageRequest>({
    recipient_id: "",
    subject: "",
    body: "",
  });

  const { data, isLoading, error, refetch } = useMessages({ folder: activeFolder });
  const { data: unreadData } = useMessageUnreadCount();
  const createMutation = useCreateMessage();
  const markAsReadMutation = useMarkMessageAsRead();
  const deleteMutation = useDeleteMessage();

  const handleComposeSubmit = (e: React.FormEvent) => {
    e.preventDefault();
    createMutation.mutate(composeForm, {
      onSuccess: () => {
        setShowCompose(false);
        setComposeForm({ recipient_id: "", subject: "", body: "" });
        refetch();
      },
    });
  };

  const handleReply = (message: Message) => {
    setSelectedMessage(message);
    setReplyForm({
      recipient_id: message.sender_id,
      subject: message.subject.startsWith("Re: ") ? message.subject : `Re: ${message.subject}`,
      body: "",
      parent_id: message.id,
    });
  };

  const handleReplySubmit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!selectedMessage) return;
    createMutation.mutate(replyForm, {
      onSuccess: () => {
        setSelectedMessage(null);
        setReplyForm({ recipient_id: "", subject: "", body: "" });
        refetch();
      },
    });
  };

  const handleDelete = (id: string) => {
    if (confirm("Tem certeza que deseja excluir esta mensagem?")) {
      deleteMutation.mutate(id);
    }
  };

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar mensagens</div>;

  const showPagination = data && data.last_page > 1;
  const paginationElement = showPagination ? (
    <div className="px-6 py-4 border-t border-gray-200 flex justify-center">
      <nav className="flex items-center space-x-2">
        <button
          onClick={() => refetch()}
          className="px-3 py-1 border border-gray-300 rounded-md text-sm"
        >
          <i className="fas fa-sync-alt mr-1" />
          Atualizar
        </button>
      </nav>
    </div>
  ) : null;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-900">Mensagens</h1>
        <button
          onClick={() => setShowCompose(true)}
          className="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
        >
          <i className="fas fa-plus mr-2" />
          Nova Mensagem
        </button>
      </div>

      <div className="mb-6 bg-white rounded-lg shadow p-4">
        <div className="flex space-x-4">
          {FOLDERS.map((folder) => (
            <button
              key={folder.value}
              onClick={() => setActiveFolder(folder.value)}
              className={`flex items-center space-x-2 px-4 py-2 rounded-md text-sm font-medium transition-colors ${
                activeFolder === folder.value
                  ? "bg-blue-600 text-white"
                  : "text-gray-700 hover:bg-gray-100"
              }`}
            >
              <i className={`${folder.icon} w-5 h-5`} />
              <span>{folder.label}</span>
              {folder.value === "inbox" && unreadData && unreadData.unread_count > 0 && (
                <span className="px-2 py-0.5 text-xs bg-white text-blue-600 rounded-full">
                  {unreadData.unread_count}
                </span>
              )}
            </button>
          ))}
        </div>
      </div>

      <div className="bg-white rounded-lg shadow overflow-hidden">
        {data?.data.length === 0 ? (
          <div className="p-8 text-center text-gray-500">
            {activeFolder === "inbox"
              ? "Nenhuma mensagem na caixa de entrada"
              : activeFolder === "sent"
              ? "Nenhuma mensagem enviada"
              : "Nenhuma mensagem arquivada"}
          </div>
        ) : (
          <>
            <div className="divide-y divide-gray-200">
              {data?.data.map((message) => (
              <button
                key={message.id}
                onClick={() => {
                  if (message.recipient_id === user?.id && !message.read_at) {
                    markAsReadMutation.mutate(message.id);
                  }
                }}
                className={`w-full text-left p-4 hover:bg-gray-50 transition-colors flex items-center space-x-3 ${
                  message.recipient_id === user?.id && !message.read_at ? "bg-blue-50" : ""
                }`}
              >
                <div className="flex-1 min-w-0">
                  <div className="flex items-center justify-between">
                    <h3 className={`font-medium ${message.recipient_id === user?.id && !message.read_at ? "font-bold" : ""} text-gray-900`}>
                      {message.subject}
                    </h3>
                    <span className="text-sm text-gray-500">
                      {new Date(message.created_at).toLocaleDateString("pt-BR", {
                        day: "2-digit",
                        month: "2-digit",
                        year: "numeric",
                        hour: "2-digit",
                        minute: "2-digit",
                      })}
                    </span>
                  </div>
                  <div className="mt-1 flex items-center text-sm text-gray-500 space-x-3">
                    <span>
                      {activeFolder === "sent"
                        ? `Para: ${message.recipient?.name || "N/A"}`
                        : `De: ${message.sender?.name || "N/A"}`}
                    </span>
                    {message.parent_id && (
                      <span className="inline-flex px-2 py-0.5 text-xs bg-gray-100 text-gray-600 rounded">
                        Resposta
                      </span>
                    )}
                  </div>
                </div>
                <button
                  onClick={(e) => {
                    e.stopPropagation();
                    handleDelete(message.id);
                  }}
                  disabled={deleteMutation.isPending}
                  className="p-2 text-gray-400 hover:text-red-600 rounded-lg hover:bg-red-50 transition-colors"
                >
                  <i className="fas fa-trash w-5 h-5" />
                </button>
              </button>
            ))}
          </div>
          {paginationElement ? paginationElement : null}
        </>)}
      </div>

      {showCompose && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex min-h-full items-center justify-center p-4">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setShowCompose(false)} />
            <div className="relative bg-white rounded-lg shadow-xl max-w-2xl w-full p-6">
              <div className="flex justify-between items-center mb-4">
                <h2 className="text-xl font-bold">Nova Mensagem</h2>
                <button onClick={() => setShowCompose(false)} className="text-gray-400 hover:text-gray-600">
                  <i className="fas fa-times w-6 h-6" />
                </button>
              </div>
              <form onSubmit={handleComposeSubmit}>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Destinatário</label>
                  <select
                    value={composeForm.recipient_id}
                    onChange={(e) => setComposeForm({ ...composeForm, recipient_id: e.target.value })}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  >
                    <option value="">Selecione um destinatário</option>
                  </select>
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Assunto</label>
                  <input
                    type="text"
                    value={composeForm.subject}
                    onChange={(e) => setComposeForm({ ...composeForm, subject: e.target.value })}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Mensagem</label>
                  <textarea
                    value={composeForm.body}
                    onChange={(e) => setComposeForm({ ...composeForm, body: e.target.value })}
                    rows={6}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                <div className="flex justify-end space-x-3">
                  <button
                    type="button"
                    onClick={() => setShowCompose(false)}
                    className="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
                  >
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    disabled={createMutation.isPending}
                    className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
                  >
                    {createMutation.isPending ? "Enviando..." : "Enviar"}
                  </button>
                </div>
              </form>
            </div>
          </div>
        </div>
      )}

      {selectedMessage && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex min-h-full items-center justify-center p-4">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" onClick={() => setSelectedMessage(null)} />
            <div className="relative bg-white rounded-lg shadow-xl max-w-2xl w-full p-6">
              <div className="flex justify-between items-center mb-4">
                <h2 className="text-xl font-bold">Responder: {selectedMessage.subject}</h2>
                <button onClick={() => setSelectedMessage(null)} className="text-gray-400 hover:text-gray-600">
                  <i className="fas fa-times w-6 h-6" />
                </button>
              </div>
              <form onSubmit={handleReplySubmit}>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Para</label>
                  <input
                    type="text"
                    value={selectedMessage.sender?.name || ""}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md bg-gray-50"
                    readOnly
                  />
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Assunto</label>
                  <input
                    type="text"
                    value={replyForm.subject}
                    onChange={(e) => setReplyForm({ ...replyForm, subject: e.target.value })}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                <div className="mb-4">
                  <label className="block text-sm font-medium text-gray-700 mb-1">Mensagem</label>
                  <textarea
                    value={replyForm.body}
                    onChange={(e) => setReplyForm({ ...replyForm, body: e.target.value })}
                    rows={6}
                    className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
                    required
                  />
                </div>
                <div className="flex justify-end space-x-3">
                  <button
                    type="button"
                    onClick={() => setSelectedMessage(null)}
                    className="px-4 py-2 border border-gray-300 rounded-md text-gray-700 hover:bg-gray-50"
                  >
                    Cancelar
                  </button>
                  <button
                    type="submit"
                    disabled={createMutation.isPending}
                    className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 disabled:opacity-50"
                  >
                    {createMutation.isPending ? "Enviando..." : "Responder"}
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
