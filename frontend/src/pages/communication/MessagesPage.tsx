import { useState, type FormEvent } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { FormModal } from "@/components/resource/FormModal";
import { ResourcePage } from "@/components/resource/ResourcePage";
import { Tabs } from "@/components/resource/Tabs";
import { ErrorBox, inputClass, Loading, Modal, primaryButton } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatDateTime } from "@/lib/format";
import { apiError } from "@/lib/resource";
import { sources } from "@/lib/sources";
import { api } from "@/services/api";

interface Message {
  id: string;
  sender_id: string;
  recipient_id: string;
  subject: string;
  body: string;
  read_at?: string | null;
  created_at: string;
  sender?: { name: string };
  recipient?: { name: string };
  replies?: Message[];
  /** A mensagem inicial foi removida por este utilizador; só restam respostas posteriores. */
  removed?: boolean;
}

function Conversation({ id, onClose }: { id: string; onClose: () => void }) {
  const { user } = useAuth();
  const queryClient = useQueryClient();
  const [error, setError] = useState<string | null>(null);
  const [sending, setSending] = useState(false);
  const conversation = useQuery({
    queryKey: ["message", id],
    queryFn: async () => {
      const { data } = await api.get<Message>(`/v1/messages/${id}`);
      // Abrir marca como lida: atualiza a lista e o contador.
      queryClient.invalidateQueries({ queryKey: ["unread"] });
      queryClient.invalidateQueries({ queryKey: ["resource", "messages"] });
      return data;
    },
  });
  const root = conversation.data;
  const thread = root ? [...(root.removed ? [] : [root]), ...(root.replies ?? [])].sort((a, b) => a.created_at.localeCompare(b.created_at)) : [];

  const reply = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = event.currentTarget;
    setSending(true);
    setError(null);
    try {
      await api.post("/v1/messages", {
        parent_id: root!.id,
        recipient_id: root!.sender_id === user?.id ? root!.recipient_id : root!.sender_id,
        subject: root!.subject.startsWith("Re: ") ? root!.subject : `Re: ${root!.subject}`,
        body: new FormData(form).get("body"),
      });
      form.reset();
      await queryClient.invalidateQueries({ queryKey: ["message", id] });
    } catch (err) {
      setError(apiError(err));
    } finally {
      setSending(false);
    }
  };

  return (
    <Modal title={root?.subject ?? "Mensagem"} onClose={onClose}>
      <ErrorBox message={error ?? (conversation.error ? apiError(conversation.error) : null)} />
      {conversation.isLoading && <Loading />}
      <div className="space-y-4 max-h-[50vh] overflow-y-auto">
        {thread.map((message) => (
          <div key={message.id} className={`p-4 rounded-lg ${message.sender_id === user?.id ? "bg-primary-50 ml-8" : "bg-gray-50 mr-8"}`}>
            <p className="text-xs text-gray-500 mb-1">{message.sender?.name} · {formatDateTime(message.created_at)}</p>
            <p className="whitespace-pre-wrap text-gray-900">{message.body}</p>
          </div>
        ))}
      </div>
      {root && (
        <form onSubmit={reply} className="mt-4 space-y-3">
          <textarea name="body" rows={3} required placeholder="Escreva uma resposta..." aria-label="Resposta" className={inputClass} />
          <button type="submit" disabled={sending} className={primaryButton}>{sending ? "Enviando..." : "Responder"}</button>
        </form>
      )}
    </Modal>
  );
}

export function MessagesPage() {
  const { user, hasPermission } = useAuth();
  const queryClient = useQueryClient();
  const [openId, setOpenId] = useState<string | null>(null);
  const [composing, setComposing] = useState(false);
  const unread = (message: Message) => [message, ...(message.replies ?? [])].some((m) => m.recipient_id === user?.id && !m.read_at);

  const folder = (name: "inbox" | "sent", title: string) => (
    <ResourcePage<Message>
      title={title}
      endpoint="messages"
      params={{ folder: name }}
      columns={[
        {
          header: "Assunto",
          render: (m) => (
            <button type="button" onClick={() => setOpenId(m.id)} className={`text-left text-primary-700 hover:underline ${unread(m) ? "font-bold" : ""}`}>
              {m.subject}{m.replies?.length ? ` (${m.replies.length + (m.removed ? 0 : 1)})` : ""}
            </button>
          ),
        },
        { header: "De", render: (m) => m.sender?.name },
        { header: "Para", render: (m) => m.recipient?.name },
        { header: "Data", render: (m) => formatDateTime(m.created_at) },
      ]}
      actions={[{ label: "Excluir", danger: true, method: "delete", url: (m) => `messages/${m.id}`, confirm: "Excluir esta conversa da sua caixa? O outro participante continua a vê-la." }]}
    />
  );

  return (
    <div className="space-y-6">
      {hasPermission("communication.send") && (
        <button type="button" onClick={() => setComposing(true)} className={primaryButton}><i className="fas fa-pen mr-2" />Nova Mensagem</button>
      )}
      <Tabs tabs={[{ id: "entrada", label: "Entrada", content: folder("inbox", "Caixa de entrada") }, { id: "enviadas", label: "Enviadas", content: folder("sent", "Enviadas") }]} />
      {openId && <Conversation id={openId} onClose={() => setOpenId(null)} />}
      {composing && (
        <FormModal
          title="Nova Mensagem"
          submitLabel="Enviar"
          fields={[
            { name: "recipient_id", label: "Destinatário", type: "select", source: sources.people, required: true, wide: true },
            { name: "subject", label: "Assunto", required: true, wide: true },
            { name: "body", label: "Mensagem", type: "textarea", required: true },
          ]}
          onClose={() => setComposing(false)}
          onSubmit={async (payload) => {
            await api.post("/v1/messages", payload);
            await queryClient.invalidateQueries();
          }}
        />
      )}
    </div>
  );
}
