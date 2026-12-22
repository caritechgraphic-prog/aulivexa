import { useState } from "react";
import { useInvoices, useMyInvoices, useMarkInvoiceAsPaid } from "@/hooks/useSubscriptions";
import type { Invoice, InvoiceStatus, InvoiceFilters } from "@/types/subscriptions";
import { INVOICE_STATUS_LABELS, INVOICE_STATUS_COLORS } from "@/types/subscriptions";
import { useAuth } from "@/contexts/AuthContext";

export function InvoicesPage() {
  const { user, hasRole } = useAuth();
  const isSuperAdmin = hasRole("super-admin");

  const [filters, setFilters] = useState<InvoiceFilters>({
    status: "",
    subscription_id: "",
    per_page: 20,
    page: 1,
  });

  const { data, isLoading, error, refetch } = isSuperAdmin
    ? useInvoices(filters)
    : useMyInvoices(filters);
  const markAsPaidMutation = useMarkInvoiceAsPaid();

  const handleMarkAsPaid = (id: string) => {
    if (confirm("Confirmar pagamento desta fatura?")) {
      markAsPaidMutation.mutate(id);
    }
  };

  const getStatusConfig = (status: InvoiceStatus) => ({
    label: INVOICE_STATUS_LABELS[status],
    color: INVOICE_STATUS_COLORS[status],
  });

  if (isLoading) return <div className="flex items-center justify-center h-64">Carregando...</div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar faturas</div>;

  const showPagination = data && data.last_page > 1;
  const currentPage = filters.page ?? 1;
  const paginationElement = showPagination ? (
    <div className="px-6 py-4 border-t border-gray-200 flex justify-center">
      <nav className="flex items-center space-x-2">
        <button
          onClick={() => setFilters({ ...filters, page: currentPage - 1 })}
          disabled={currentPage === 1}
          className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
        >
          Anterior
        </button>
        <span className="px-3 py-1 text-sm text-gray-700">
          Página {currentPage} de {data.last_page}
        </span>
        <button
          onClick={() => setFilters({ ...filters, page: currentPage + 1 })}
          disabled={currentPage === data.last_page}
          className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
        >
          Próxima
        </button>
      </nav>
    </div>
  ) : null;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-900">Faturas</h1>
      </div>

      <div className="mb-6 bg-white rounded-lg shadow p-4">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select
              value={filters.status}
              onChange={(e) => setFilters({ ...filters, status: e.target.value as InvoiceStatus | "" })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
              <option value="draft">Rascunho</option>
              <option value="open">Aberta</option>
              <option value="paid">Paga</option>
              <option value="void">Anulada</option>
              <option value="uncollectible">Não cobrável</option>
            </select>
          </div>
          <div className="flex items-end">
            <button
              onClick={() => refetch()}
              className="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
            >
              Filtrar
            </button>
          </div>
        </div>
      </div>

      <div className="bg-white rounded-lg shadow overflow-hidden">
        {data?.data.length === 0 ? (
          <div className="p-8 text-center text-gray-500">Nenhuma fatura encontrada</div>
        ) : (
          <>
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead className="bg-gray-50">
                  <tr>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Número
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Assinatura / Plano
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Período
                    </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Vencimento
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Valor
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Status
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Ações
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-200">
                {data?.data.map((invoice) => {
                  const statusConfig = getStatusConfig(invoice.status);
                  const isOverdue = invoice.is_overdue;
                  const isPaid = invoice.is_paid;

                  return (
                    <tr key={invoice.id} className={`hover:bg-gray-50 ${isOverdue && !isPaid ? "bg-red-50" : ""}`}>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <div className="text-sm font-medium text-gray-900">{invoice.invoice_number}</div>
                        {isSuperAdmin && invoice.tenant && (
                          <div className="text-sm text-gray-500">{invoice.tenant.name}</div>
                        )}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {invoice.subscription?.plan?.name || "N/A"}
                        <div className="text-xs text-gray-500">
                          {invoice.billing_cycle === "yearly" ? "Anual" : "Mensal"}
                        </div>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {new Date(invoice.period_start).toLocaleDateString("pt-BR")} -{" "}
                        {new Date(invoice.period_end).toLocaleDateString("pt-BR")}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {new Date(invoice.due_date).toLocaleDateString("pt-BR")}
                        {isOverdue && !isPaid && (
                          <span className="ml-2 inline-flex px-2 py-0.5 text-xs bg-red-100 text-red-800 rounded">
                            Vencida
                          </span>
                        )}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                        {invoice.formatted_amount || `${invoice.amount.toFixed(2).replace(".", ",")} ${invoice.currency}`}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap">
                        <span
                          className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${statusConfig.color}`}
                        >
                          {statusConfig.label}
                        </span>
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                        {!isPaid && invoice.status !== "void" && invoice.status !== "uncollectible" && (
                          <button
                            onClick={() => handleMarkAsPaid(invoice.id)}
                            disabled={markAsPaidMutation.isPending}
                            className="text-green-600 hover:text-green-900 disabled:text-gray-400"
                          >
                            Marcar como Paga
                          </button>
                        )}
                        {invoice.pdf_url && (
                          <a
                            href={invoice.pdf_url}
                            target="_blank"
                            rel="noopener noreferrer"
                            className="text-blue-600 hover:text-blue-900"
                          >
                            Ver PDF
                          </a>
                        )}
                      </td>
                    </tr>
                  );
                })}
              </tbody>
            </table>
          </div>
          {paginationElement ? paginationElement : null}
        </>)}
      </div>
    </div>
  );
}
