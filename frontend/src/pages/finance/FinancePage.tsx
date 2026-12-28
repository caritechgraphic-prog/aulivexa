import { useQuery } from "@tanstack/react-query";
import { Tabs } from "@/components/resource/Tabs";
import { ErrorBox, Loading, PageHeader, StatCard } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatCurrency } from "@/lib/format";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";
import { DiscountsTab } from "./DiscountsTab";
import { ExpenseCategoriesTab, ExpensesTab } from "./ExpensesTab";
import { FeesTab } from "./FeesTab";
import { PaymentsTab } from "./PaymentsTab";

type Summary = Record<"total_revenue" | "total_expenses" | "balance" | "pending_fees" | "overdue_count", number>;

function SummaryTab() {
  const { data, isLoading, error } = useQuery({
    queryKey: ["finance-dashboard"],
    queryFn: async () => (await api.get<Summary>("/v1/finance/dashboard")).data,
  });
  const cards: [string, string | number, string][] = data
    ? [
        ["Receita total", formatCurrency(data.total_revenue), "fa-arrow-down"],
        ["Despesas pagas", formatCurrency(data.total_expenses), "fa-arrow-up"],
        ["Saldo", formatCurrency(data.balance), "fa-balance-scale"],
        ["Taxas em aberto", formatCurrency(data.pending_fees), "fa-coins"],
        ["Taxas vencidas", data.overdue_count, "fa-exclamation-circle"],
      ]
    : [];
  return (
    <div className="space-y-6">
      <PageHeader title="Resumo financeiro" />
      <ErrorBox message={error ? apiError(error) : null} />
      {isLoading && <Loading />}
      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        {cards.map(([label, value, icon]) => (
          <StatCard key={label} label={label} value={value} icon={icon} tone={label === "Taxas vencidas" && Number(value) > 0 ? "red" : "blue"} />
        ))}
      </div>
    </div>
  );
}

export function FinancePage() {
  const { hasRole } = useAuth();
  const own = [
    { id: "taxas", label: "Taxas", content: <FeesTab /> },
    { id: "pagamentos", label: "Pagamentos", content: <PaymentsTab /> },
  ];
  // Encarregados só consultam as taxas e pagamentos dos seus educandos.
  if (hasRole("parent")) return <Tabs tabs={own} />;
  return (
    <Tabs
      tabs={[
        { id: "resumo", label: "Resumo", content: <SummaryTab /> },
        ...own,
        { id: "despesas", label: "Despesas", content: <ExpensesTab /> },
        { id: "categorias", label: "Categorias", content: <ExpenseCategoriesTab /> },
        { id: "descontos", label: "Descontos", content: <DiscountsTab /> },
      ]}
    />
  );
}
