import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge } from "@/components/resource/ui";
import { formatCurrency, formatDate, today } from "@/lib/format";
import { options } from "@/lib/labels";

interface Discount {
  id: string;
  name: string;
  code: string;
  type: "percentage" | "fixed_amount";
  value: number;
  max_uses?: number | null;
  used_count: number;
  valid_from: string;
  valid_until: string;
  is_active: boolean;
}

export function DiscountsTab() {
  return (
    <ResourcePage<Discount>
      title="Descontos"
      subtitle="Aplique-os a uma taxa através da ação Desconto, no separador Taxas"
      endpoint="discounts"
      newLabel="Novo Desconto"
      can={{ create: "finance.create", edit: "finance.edit", delete: "finance.delete" }}
      fields={[
        { name: "name", label: "Nome", required: true },
        { name: "code", label: "Código", required: true },
        { name: "type", label: "Tipo", type: "select", options: options({ percentage: "Percentagem", fixed_amount: "Valor fixo" }), required: true, default: "percentage" },
        { name: "value", label: "Valor", type: "number", required: true },
        { name: "valid_from", label: "Válido desde", type: "date", required: true, default: today() },
        { name: "valid_until", label: "Válido até", type: "date", required: true },
        { name: "max_uses", label: "Limite de utilizações", type: "number" },
        { name: "is_active", label: "Ativo", type: "checkbox", default: true },
      ]}
      columns={[
        { header: "Nome", render: (d) => <span className="font-medium">{d.name}</span> },
        { header: "Código", render: (d) => d.code },
        { header: "Valor", render: (d) => (d.type === "percentage" ? `${d.value}%` : formatCurrency(d.value)) },
        { header: "Utilizações", render: (d) => `${d.used_count}${d.max_uses ? ` / ${d.max_uses}` : ""}` },
        { header: "Validade", render: (d) => `${formatDate(d.valid_from)} a ${formatDate(d.valid_until)}` },
        { header: "Estado", render: (d) => <Badge value={d.is_active ? "Ativo" : "Inativo"} tone={d.is_active ? "green" : "gray"} /> },
      ]}
    />
  );
}
