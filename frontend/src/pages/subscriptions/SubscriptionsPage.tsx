import { useState } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import axios from "axios";
import { FormModal } from "@/components/resource/FormModal";
import { ResourcePage, type RowAction } from "@/components/resource/ResourcePage";
import type { Field } from "@/components/resource/fields";
import { Badge, Card, ErrorBox, Loading, PageHeader, primaryButton, secondaryButton } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatDate } from "@/lib/format";
import { BILLING_CYCLE, options, SUBSCRIPTION_STATUS } from "@/lib/labels";
import { apiError } from "@/lib/resource";
import { sources } from "@/lib/sources";
import { api } from "@/services/api";
import type { Subscription } from "@/types/subscriptions";

const planField: Field = { name: "plan_id", label: "Plano", type: "select", source: sources.plans, required: true };
const cycleField = (value = "monthly"): Field => ({ name: "billing_cycle", label: "Cobrança", type: "select", options: options(BILLING_CYCLE), required: true, default: value });
const price = (s: Subscription) => (s.billing_cycle === "yearly" ? s.plan?.formatted_price_yearly : s.plan?.formatted_price_monthly);
const running = (s: Subscription) => ["active", "trialing", "past_due"].includes(s.status);

const actions: RowAction<Subscription>[] = [
  { label: "Trocar plano", visible: running, url: (s) => `subscriptions/${s.id}/change-plan`, fields: (s) => [{ ...planField, hint: "O novo preço aplica-se à próxima fatura" }, cycleField(s.billing_cycle)] },
  {
    label: "Cancelar", danger: true, visible: (s) => running(s) && !s.cancel_at_period_end, url: (s) => `subscriptions/${s.id}/cancel`,
    fields: () => [{ name: "at_period_end", label: "Manter o acesso até ao fim do período pago", type: "checkbox", default: true, wide: true }],
  },
  { label: "Reativar", visible: (s) => s.status === "cancelled" || s.cancel_at_period_end, url: (s) => `subscriptions/${s.id}/reactivate`, confirm: "Reativar esta assinatura?" },
];

function MySubscription() {
  const queryClient = useQueryClient();
  const isAdmin = useAuth().hasRole("admin");
  const [pending, setPending] = useState<RowAction<Subscription> | null>(null);
  const [actionError, setActionError] = useState<string | null>(null);
  const { data: subscription, isLoading, error } = useQuery({
    queryKey: ["my-subscription"],
    queryFn: async () => {
      try {
        return (await api.get<Subscription>("/v1/subscription")).data;
      } catch (err) {
        if (axios.isAxiosError(err) && err.response?.status === 404) return null;
        throw err;
      }
    },
  });
  const send = async (action: RowAction<Subscription>, payload = {}) => {
    await api.post(`/v1/${action.url!(subscription!)}`, payload);
    await queryClient.invalidateQueries();
  };
  const start = async (action: RowAction<Subscription>) => {
    if (action.fields) return setPending(action);
    if (action.confirm && !window.confirm(action.confirm)) return;
    setActionError(null);
    await send(action).catch((err) => setActionError(apiError(err)));
  };

  if (isLoading) return <Loading />;
  if (error) return <ErrorBox message={apiError(error)} />;
  if (!subscription) {
    return <Card className="p-12 text-center text-gray-600">A instituição não possui uma assinatura. Contacte o administrador da plataforma para ativar um plano.</Card>;
  }
  const plan = subscription.plan;
  const details: [string, string | number | undefined][] = [
    ["Cobrança", BILLING_CYCLE[subscription.billing_cycle]],
    ["Valor", price(subscription)],
    [subscription.cancel_at_period_end ? "Termina em" : "Próxima renovação", formatDate(subscription.current_period_end)],
    ["Alunos", plan?.max_students ?? "Ilimitado"],
    ["Professores", plan?.max_teachers ?? "Ilimitado"],
    ["Filiais", plan?.max_branches ?? "Ilimitado"],
  ];
  return (
    <div className="space-y-6">
      <PageHeader title="Minha Assinatura" />
      <ErrorBox message={actionError} />
      <Card className="p-6 space-y-6">
        <div className="flex items-center gap-3">
          <h2 className="text-xl font-semibold text-gray-900">{plan?.name}</h2>
          <Badge value={subscription.status} labels={SUBSCRIPTION_STATUS} />
          {subscription.cancel_at_period_end && <Badge value="Cancelamento agendado" tone="yellow" />}
        </div>
        <dl className="grid grid-cols-2 md:grid-cols-3 gap-4">
          {details.map(([label, value]) => (
            <div key={label}><dt className="text-sm text-gray-500">{label}</dt><dd className="font-medium text-gray-900">{value}</dd></div>
          ))}
        </dl>
        {isAdmin && (
          <div className="flex flex-wrap gap-3">
            {actions.filter((action) => action.visible!(subscription)).map((action) => (
              <button key={action.label} type="button" onClick={() => start(action)} className={action.danger ? secondaryButton : primaryButton}>{action.label}</button>
            ))}
          </div>
        )}
      </Card>
      {pending && <FormModal title={pending.label} submitLabel="Confirmar" fields={pending.fields!(subscription)} onClose={() => setPending(null)} onSubmit={(payload) => send(pending, payload)} />}
    </div>
  );
}

export function SubscriptionsPage() {
  const isSuperAdmin = useAuth().hasRole("super-admin");
  if (!isSuperAdmin) return <MySubscription />;
  return (
    <ResourcePage<Subscription>
      title="Assinaturas"
      endpoint="subscriptions"
      newLabel="Nova Assinatura"
      can={{ create: "subscriptions.create" }}
      filters={[{ name: "status", label: "Status", type: "select", options: options(SUBSCRIPTION_STATUS) }]}
      fields={[
        { name: "tenant_id", label: "Instituição", type: "select", source: sources.institutions, required: true },
        planField,
        cycleField(),
        { name: "trial_days", label: "Dias de teste", type: "number", required: true, default: "0" },
      ]}
      columns={[
        { header: "Instituição", render: (s) => s.tenant?.name },
        { header: "Plano", render: (s) => s.plan?.name },
        { header: "Valor", render: (s) => `${price(s)} (${BILLING_CYCLE[s.billing_cycle]})` },
        { header: "Período atual", render: (s) => `${formatDate(s.current_period_start)} a ${formatDate(s.current_period_end)}` },
        { header: "Status", render: (s) => <><Badge value={s.status} labels={SUBSCRIPTION_STATUS} />{s.cancel_at_period_end && <p className="text-xs text-gray-500">cancela no fim</p>}</> },
      ]}
      actions={actions}
    />
  );
}
