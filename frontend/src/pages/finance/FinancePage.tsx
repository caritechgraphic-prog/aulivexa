import { useState } from "react";
import { useFinanceDashboard } from "@/hooks/useFinance";
import { FeesTab } from "./FeesTab";
import { PaymentsTab } from "./PaymentsTab";
import { ExpensesTab } from "./ExpensesTab";
import { DiscountsTab } from "./DiscountsTab";

export function FinancePage() {
  const [activeTab, setActiveTab] = useState<"fees" | "payments" | "expenses" | "dashboard" | "discounts">("dashboard");
  const { data: dashboard, isLoading } = useFinanceDashboard();

  const formatCurrency = (value: number) => {
    return new Intl.NumberFormat("pt-BR", {
      style: "currency",
      currency: "BRL",
    }).format(value);
  };

  return (
    <div className="space-y-6">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h1 className="text-2xl font-bold text-gray-900">Financeiro</h1>
          <p className="text-gray-600 mt-1">Gerencie as finanças da instituição</p>
        </div>
      </div>

      <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div className="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500">Receita Total</p>
              <p className="mt-1 text-3xl font-bold text-gray-900">
                {dashboard ? formatCurrency(dashboard.total_revenue) : "R$ 0,00"}
              </p>
            </div>
            <div className="text-4xl text-green-600">
              <i className="fas fa-arrow-up" />
            </div>
          </div>
        </div>

        <div className="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500">Despesas Totais</p>
              <p className="mt-1 text-3xl font-bold text-gray-900">
                {dashboard ? formatCurrency(dashboard.total_expenses) : "R$ 0,00"}
              </p>
            </div>
            <div className="text-4xl text-red-600">
              <i className="fas fa-arrow-down" />
            </div>
          </div>
        </div>

        <div className="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500">Saldo</p>
              <p className="mt-1 text-3xl font-bold text-gray-900">
                {dashboard ? formatCurrency(dashboard.balance) : "R$ 0,00"}
              </p>
            </div>
            <div className="text-4xl text-primary-600">
              <i className="fas fa-coins" />
            </div>
          </div>
        </div>

        <div className="bg-white rounded-xl shadow-sm p-6 border border-gray-100">
          <div className="flex items-center justify-between">
            <div>
              <p className="text-sm font-medium text-gray-500">Taxas Pendentes</p>
              <p className="mt-1 text-3xl font-bold text-gray-900">
                {dashboard ? formatCurrency(dashboard.pending_fees) : "R$ 0,00"}
              </p>
              {dashboard && dashboard.overdue_count > 0 && (
                <p className="text-sm text-red-600 mt-1">
                  {dashboard.overdue_count} vencidas
                </p>
              )}
            </div>
            <div className="text-4xl text-yellow-600">
              <i className="fas fa-clock" />
            </div>
          </div>
        </div>
      </div>

      <div className="bg-white rounded-xl shadow-sm border border-gray-100">
        <div className="border-b border-gray-200">
          <nav className="flex -mb-px" aria-label="Tabs">
            <button
              onClick={() => setActiveTab("dashboard")}
              className={`py-4 px-6 text-sm font-medium border-b-2 transition-colors ${
                activeTab === "dashboard"
                  ? "border-primary-600 text-primary-600"
                  : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300"
              }`}
            >
              <i className="fas fa-tachometer-alt mr-2" />
              Dashboard
            </button>
            <button
              onClick={() => setActiveTab("fees")}
              className={`py-4 px-6 text-sm font-medium border-b-2 transition-colors ${
                activeTab === "fees"
                  ? "border-primary-600 text-primary-600"
                  : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300"
              }`}
            >
              <i className="fas fa-file-invoice-dollar mr-2" />
              Taxas
            </button>
            <button
              onClick={() => setActiveTab("payments")}
              className={`py-4 px-6 text-sm font-medium border-b-2 transition-colors ${
                activeTab === "payments"
                  ? "border-primary-600 text-primary-600"
                  : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300"
              }`}
            >
              <i className="fas fa-money-check-alt mr-2" />
              Pagamentos
            </button>
            <button
              onClick={() => setActiveTab("expenses")}
              className={`py-4 px-6 text-sm font-medium border-b-2 transition-colors ${
                activeTab === "expenses"
                  ? "border-primary-600 text-primary-600"
                  : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300"
              }`}
            >
              <i className="fas fa-receipt mr-2" />
              Despesas
            </button>
            <button
              onClick={() => setActiveTab("discounts")}
              className={`py-4 px-6 text-sm font-medium border-b-2 transition-colors ${
                activeTab === "discounts"
                  ? "border-primary-600 text-primary-600"
                  : "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300"
              }`}
            >
              <i className="fas fa-percentage mr-2" />
              Descontos
            </button>
          </nav>
        </div>

        <div className="p-6">
          {activeTab === "dashboard" && (
            <div className="space-y-6">
              <div className="bg-gray-50 rounded-lg p-6">
                <h3 className="text-lg font-semibold text-gray-900 mb-4">Resumo Financeiro</h3>
                <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
                  <div className="bg-white p-4 rounded border">
                    <h4 className="font-medium text-gray-900 mb-2">Visão Geral</h4>
                    <ul className="space-y-2 text-sm text-gray-600">
                      <li>Receita total: {dashboard ? formatCurrency(dashboard.total_revenue) : "R$ 0,00"}</li>
                      <li>Despesas pagas: {dashboard ? formatCurrency(dashboard.total_expenses) : "R$ 0,00"}</li>
                      <li>Saldo atual: {dashboard ? formatCurrency(dashboard.balance) : "R$ 0,00"}</li>
                      <li>Taxas a receber: {dashboard ? formatCurrency(dashboard.pending_fees) : "R$ 0,00"}</li>
                      <li>Taxas vencidas: {dashboard?.overdue_count || 0}</li>
                    </ul>
                  </div>
                  <div className="bg-white p-4 rounded border">
                    <h4 className="font-medium text-gray-900 mb-2">Ações Rápidas</h4>
                    <div className="flex flex-wrap gap-2">
                      <button
                        onClick={() => setActiveTab("fees")}
                        className="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 transition-colors text-sm"
                      >
                        <i className="fas fa-plus mr-2" /> Nova Taxa
                      </button>
                      <button
                        onClick={() => setActiveTab("payments")}
                        className="px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition-colors text-sm"
                      >
                        <i className="fas fa-money-check-alt mr-2" /> Registrar Pagamento
                      </button>
                      <button
                        onClick={() => setActiveTab("expenses")}
                        className="px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition-colors text-sm"
                      >
                        <i className="fas fa-receipt mr-2" /> Nova Despesa
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          )}

          {activeTab === "fees" && <FeesTab />}
          {activeTab === "payments" && <PaymentsTab />}
          {activeTab === "expenses" && <ExpensesTab />}
          {activeTab === "discounts" && <DiscountsTab />}
        </div>
      </div>
    </div>
  );
}
