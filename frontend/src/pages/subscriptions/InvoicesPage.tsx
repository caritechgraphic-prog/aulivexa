import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatDate } from "@/lib/format";
import { BILLING_CYCLE, INVOICE_STATUS, options } from "@/lib/labels";
import type { Invoice } from "@/types/subscriptions";

export function InvoicesPage() {
  const isSuperAdmin = useAuth().hasRole("super-admin");
  return (
    <ResourcePage<Invoice>
      title="Faturas"
      subtitle="Faturas das assinaturas da plataforma"
      endpoint="invoices"
      filters={[{ name: "status", label: "Status", type: "select", options: options(INVOICE_STATUS) }]}
      columns={[
        { header: "Número", render: (i) => <><p className="font-medium">{i.invoice_number}</p><p className="text-gray-500">{i.subscription?.tenant?.name}</p></> },
        { header: "Plano", render: (i) => `${i.subscription?.plan?.name ?? "-"} (${BILLING_CYCLE[i.billing_cycle]})` },
        { header: "Período", render: (i) => `${formatDate(i.period_start)} a ${formatDate(i.period_end)}` },
        { header: "Vencimento", render: (i) => <span className={i.is_overdue ? "text-red-600 font-medium" : ""}>{formatDate(i.due_date)}</span> },
        { header: "Valor", render: (i) => i.formatted_amount },
        { header: "Status", render: (i) => <Badge value={i.status} labels={INVOICE_STATUS} /> },
      ]}
      actions={isSuperAdmin ? [{ label: "Marcar como paga", visible: (i) => i.status === "open", url: (i) => `invoices/${i.id}/pay`, confirm: "Confirmar o pagamento desta fatura?" }] : []}
    />
  );
}
