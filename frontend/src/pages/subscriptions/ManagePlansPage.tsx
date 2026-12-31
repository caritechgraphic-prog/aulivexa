import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge } from "@/components/resource/ui";
import type { Plan } from "@/types/subscriptions";

export function ManagePlansPage() {
  return (
    <ResourcePage<Plan>
      title="Planos"
      subtitle="Os planos ativos aparecem na página pública com estes preços e limites"
      endpoint="plans"
      newLabel="Novo Plano"
      can={{ create: "subscriptions.manage", edit: "subscriptions.manage", delete: "subscriptions.manage" }}
      fields={[
        { name: "name", label: "Nome", required: true },
        { name: "slug", label: "Identificador (slug)", required: true },
        { name: "price_monthly", label: "Preço mensal (MT)", type: "number", required: true },
        { name: "price_yearly", label: "Preço anual (MT)", type: "number", required: true },
        { name: "max_students", label: "Máx. alunos", type: "number", hint: "Vazio: ilimitado" },
        { name: "max_teachers", label: "Máx. professores", type: "number", hint: "Vazio: ilimitado" },
        { name: "max_branches", label: "Máx. filiais", type: "number", hint: "Vazio: ilimitado" },
        { name: "sort_order", label: "Ordem", type: "number", required: true, default: "0" },
        { name: "description", label: "Descrição", type: "textarea" },
        { name: "features", label: "Recursos (um por linha)", type: "lines" },
        { name: "is_active", label: "Ativo", type: "checkbox", default: true },
        { name: "is_popular", label: "Destacar como popular", type: "checkbox" },
      ]}
      columns={[
        { header: "Plano", render: (p) => <span className="font-medium">{p.name}</span> },
        { header: "Mensal", render: (p) => p.formatted_price_monthly },
        { header: "Anual", render: (p) => p.formatted_price_yearly },
        { header: "Alunos", render: (p) => p.max_students ?? "Ilimitado" },
        { header: "Estado", render: (p) => <Badge value={p.is_active ? "Ativo" : "Inativo"} tone={p.is_active ? "green" : "gray"} /> },
      ]}
    />
  );
}
