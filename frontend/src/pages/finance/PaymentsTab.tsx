import { ResourcePage } from "@/components/resource/ResourcePage";
import { formatCurrency, formatDate, today } from "@/lib/format";
import { options, PAYMENT_METHOD } from "@/lib/labels";
import { sources } from "@/lib/sources";

interface Payment {
  id: string;
  amount: number;
  payment_date: string;
  method: string;
  reference?: string;
  fee?: { name: string };
  student?: { name: string };
  user?: { name: string };
}

export function PaymentsTab() {
  return (
    <ResourcePage<Payment>
      title="Pagamentos"
      endpoint="payments"
      newLabel="Registrar Pagamento"
      searchable
      can={{ create: "finance.payments" }}
      filters={[
        { name: "method", label: "Método", type: "select", options: options(PAYMENT_METHOD) },
        { name: "date_from", label: "De", type: "date" },
        { name: "date_to", label: "Até", type: "date" },
      ]}
      fields={[
        { name: "fee_id", label: "Taxa em aberto", type: "select", source: sources.openFees, required: true, wide: true },
        { name: "amount", label: "Valor", type: "number", required: true },
        { name: "payment_date", label: "Data", type: "date", required: true, default: today() },
        { name: "method", label: "Método", type: "select", options: options(PAYMENT_METHOD), required: true, default: "cash" },
        { name: "reference", label: "Referência" },
        { name: "notes", label: "Observações", type: "textarea" },
      ]}
      columns={[
        { header: "Data", render: (p) => formatDate(p.payment_date) },
        { header: "Aluno", render: (p) => p.student?.name },
        { header: "Taxa", render: (p) => p.fee?.name },
        { header: "Valor", render: (p) => formatCurrency(p.amount) },
        { header: "Método", render: (p) => PAYMENT_METHOD[p.method as keyof typeof PAYMENT_METHOD] },
        { header: "Referência", render: (p) => p.reference },
        { header: "Registrado por", render: (p) => p.user?.name },
      ]}
    />
  );
}
