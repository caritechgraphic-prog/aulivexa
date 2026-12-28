import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge, Person } from "@/components/resource/ui";
import { formatCurrency, formatDate, today } from "@/lib/format";
import { FEE_STATUS, FEE_TYPE, options, PAYMENT_METHOD } from "@/lib/labels";
import { sources } from "@/lib/sources";

interface Fee {
  id: string;
  name: string;
  amount: number;
  paid_amount?: number | null;
  due_date: string;
  type: string;
  status: string;
  settings?: { discount?: { code: string } } | null;
  student?: { name: string };
}

const isOpen = (fee: Fee) => ["pending", "partial", "overdue"].includes(fee.status);
const balance = (fee: Fee) => Math.round((fee.amount - (fee.paid_amount ?? 0)) * 100) / 100;
const setStatus = (status: string) => ({
  permission: "finance.edit", method: "put" as const, url: (fee: Fee) => `fees/${fee.id}`, body: () => ({ status }),
});

export function FeesTab() {
  return (
    <ResourcePage<Fee>
      title="Taxas"
      endpoint="fees"
      newLabel="Nova Taxa"
      searchable
      can={{ create: "finance.create", edit: "finance.edit", delete: "finance.delete" }}
      filters={[
        { name: "status", label: "Status", type: "select", options: [{ value: "open", label: "Em aberto (todas)" }, ...options(FEE_STATUS)] },
        { name: "academic_year_id", label: "Ano letivo", type: "select", source: sources.academicYears },
      ]}
      fields={[
        { name: "student_id", label: "Aluno", type: "select", source: sources.students, required: true, createOnly: true },
        { name: "academic_year_id", label: "Ano letivo", type: "select", source: sources.academicYears, required: true },
        { name: "name", label: "Nome", required: true, default: "Mensalidade" },
        { name: "type", label: "Tipo", type: "select", options: options(FEE_TYPE), required: true, default: "tuition" },
        { name: "amount", label: "Valor", type: "number", required: true },
        { name: "due_date", label: "Vencimento", type: "date", required: true },
        { name: "description", label: "Descrição", type: "textarea" },
      ]}
      columns={[
        { header: "Aluno", render: (f) => <Person name={f.student?.name} /> },
        { header: "Taxa", render: (f) => <><p className="font-medium">{f.name}</p><p className="text-gray-500">{FEE_TYPE[f.type as keyof typeof FEE_TYPE]}{f.settings?.discount && ` · desconto ${f.settings.discount.code}`}</p></> },
        { header: "Valor", render: (f) => formatCurrency(f.amount) },
        { header: "Em dívida", render: (f) => formatCurrency(isOpen(f) ? balance(f) : 0) },
        { header: "Vencimento", render: (f) => formatDate(f.due_date) },
        { header: "Status", render: (f) => <Badge value={f.status} labels={FEE_STATUS} /> },
      ]}
      detail={(f) => ({
        title: f.student?.name ?? "Aluno",
        subtitle: f.name,
        status: <Badge value={f.status} labels={FEE_STATUS} />,
        items: [
          ["Tipo", FEE_TYPE[f.type as keyof typeof FEE_TYPE]],
          ["Vencimento", formatDate(f.due_date)],
          ["Desconto", f.settings?.discount?.code],
          ["Valor", formatCurrency(f.amount)],
          ["Pago", formatCurrency(f.paid_amount)],
        ],
        total: ["Em dívida", formatCurrency(isOpen(f) ? balance(f) : 0)],
      })}
      actions={[
        {
          label: "Receber", permission: "finance.payments", visible: isOpen, url: () => "payments", body: (f) => ({ fee_id: f.id }),
          fields: (f) => [
            { name: "amount", label: "Valor", type: "number", required: true, default: String(balance(f)) },
            { name: "payment_date", label: "Data", type: "date", required: true, default: today() },
            { name: "method", label: "Método", type: "select", options: options(PAYMENT_METHOD), required: true, default: "cash" },
            { name: "reference", label: "Referência" },
          ],
        },
        {
          label: "Desconto", permission: "finance.edit", visible: (f) => isOpen(f) && !f.settings?.discount, url: (f) => `fees/${f.id}/discount`,
          fields: () => [{ name: "discount_id", label: "Desconto", type: "select", source: sources.discounts, required: true }],
        },
        { label: "Isentar", ...setStatus("waived"), visible: isOpen, confirm: "Isentar o aluno desta taxa?" },
        { label: "Cancelar", ...setStatus("cancelled"), visible: isOpen, danger: true, confirm: "Cancelar esta taxa?" },
        { label: "Reabrir", ...setStatus("pending"), visible: (f) => ["waived", "cancelled"].includes(f.status) },
      ]}
    />
  );
}
