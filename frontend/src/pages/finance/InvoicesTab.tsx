import { useState } from "react";
import { useInvoices, useInvoice, useMarkInvoiceAsPaid, type Invoice } from "@/hooks/useFinance";

export function InvoicesTab() {
  const [search, setSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("");
  const [currentPage, setCurrentPage] = useState(1);
  const [showModal, setShowModal] = useState(false);
  const [viewingInvoice, setViewingInvoice] = useState<Invoice | null>(null);

  const { data, isLoading, refetch } = useInvoices({
    page: currentPage,
    per_page: 15,
    status: statusFilter,
  });

  const markPaidMutation = useMarkInvoiceAsPaid();

  const handleView = async (invoice: Invoice) => {
    setViewingInvoice(invoice);
    setShowModal(true);
  };

  const handleMarkPaid = async (invoice: Invoice) => {
    const balance = invoice.balance ?? 0;
    const amount = prompt(`Confirmar pagamento de ${new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL" }).format(balance)}`);
    if (!amount) return;
    try {
      await markPaidMutation.mutateAsync(invoice.id);
      refetch();
    } catch (error) {
      console.error("Error marking invoice as paid:", error);
    }
  };

  const formatCurrency = (value: number | undefined) => {
    return new Intl.NumberFormat("pt-BR", { style: "currency", currency: "BRL" }).format(value ?? 0);
  };

  const getStatusColor = (status: string) => {
    switch (status) {
      case "paid": return "bg-green-100 text-green-800";
      case "pending": return "bg-yellow-100 text-yellow-800";
      case "partial": return "bg-blue-100 text-blue-800";
      case "overdue": return "bg-red-100 text-red-800";
      case "cancelled": return "bg-gray-100 text-gray-800";
      case "draft": return "bg-gray-100 text-gray-800";
      default: return "bg-gray-100 text-gray-800";
    }
  };

  const statusLabels = {
    paid: "Pago",
    pending: "Pendente",
    partial: "Parcial",
    overdue: "Vencido",
    cancelled: "Cancelado",
    draft: "Rascunho",
  };

  return (
    <div className="space-y-4">
      <div className="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
          <h2 className="text-xl font-semibold text-gray-900">Faturas</h2>
          <p className="text-gray-600">Gerencie as faturas dos alunos</p>
        </div>
      </div>

      <div className="bg-gray-50 rounded-lg p-4">
        <div className="flex flex-col sm:flex-row gap-4">
          <div className="flex-1">
            <input
              type="text"
              placeholder="Pesquisar por número, aluno..."
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              className="w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
            />
          </div>
          <select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            className="px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500"
          >
            <option value="">Todos os status</option>
            <option value="paid">Pago</option>
            <option value="pending">Pendente</option>
            <option value="partial">Parcial</option>
            <option value="overdue">Vencido</option>
            <option value="cancelled">Cancelado</option>
            <option value="draft">Rascunho</option>
          </select>
        </div>
      </div>

      <div className="overflow-x-auto">
        <table className="min-w-full divide-y divide-gray-200">
          <thead className="bg-gray-50">
            <tr>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Fatura</th>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aluno</th>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Emissão</th>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Vencimento</th>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Pago</th>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Saldo</th>
              <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
              <th className="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">Ações</th>
            </tr>
          </thead>
          <tbody className="bg-white divide-y divide-gray-200">
            {data?.data.length === 0 ? (
              <tr>
                <td colSpan={9} className="px-6 py-12 text-center text-gray-500">Nenhuma fatura encontrada</td>
              </tr>
            ) : (
              data?.data.map((invoice) => (
                <tr key={invoice.id} className="hover:bg-gray-50">
                  <td className="px-6 py-4">
                    <p className="text-sm font-medium text-gray-900">{invoice.invoice_number}</p>
                  </td>
                  <td className="px-6 py-4">
                    <p className="text-sm font-medium text-gray-900">{invoice.student?.name || "N/A"}</p>
                    <p className="text-sm text-gray-500">{invoice.student?.email || ""}</p>
                  </td>
                  <td className="px-6 py-4">
                    <p className="text-sm text-gray-900">{invoice.issue_date ? new Date(invoice.issue_date).toLocaleDateString("pt-BR") : "-"}</p>
                  </td>
                  <td className="px-6 py-4">
                    <p className="text-sm text-gray-900">{new Date(invoice.due_date).toLocaleDateString("pt-BR")}</p>
                  </td>
                  <td className="px-6 py-4">
                    <p className="text-sm font-medium text-gray-900">{formatCurrency(invoice.total)}</p>
                  </td>
                  <td className="px-6 py-4">
                    <p className="text-sm text-gray-900">{formatCurrency(invoice.paid_amount)}</p>
                  </td>
                  <td className="px-6 py-4">
                    <p className="text-sm font-medium text-gray-900">{formatCurrency(invoice.balance)}</p>
                  </td>
                  <td className="px-6 py-4">
                    <span className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${getStatusColor(invoice.status)}`}>
                      {statusLabels[invoice.status as keyof typeof statusLabels] || invoice.status}
                    </span>
                  </td>
                  <td className="px-6 py-4 text-right">
                    <div className="flex items-center justify-end space-x-2">
                      <button onClick={() => handleView(invoice)} className="inline-flex items-center text-primary-600 hover:text-primary-900 text-sm font-medium">
                        <i className="fas fa-eye w-4 h-4 mr-1" />
                        Ver
                      </button>
                      {invoice.status !== "paid" && invoice.status !== "void" && (
                        <button onClick={() => handleMarkPaid(invoice)} className="inline-flex items-center text-green-600 hover:text-green-900 text-sm font-medium">
                          <i className="fas fa-check-circle w-4 h-4 mr-1" />
                          Marcar Pago
                        </button>
                      )}
                    </div>
                  </td>
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>

      {data && data.last_page > 1 && (
        <div className="flex items-center justify-between">
          <div className="text-sm text-gray-700">Mostrando {((currentPage - 1) * 15) + 1} a {Math.min(currentPage * 15, data.total)} de {data.total}</div>
          <div className="flex space-x-2">
            <button onClick={() => setCurrentPage(currentPage - 1)} disabled={currentPage === 1} className="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50">Anterior</button>
            <button onClick={() => setCurrentPage(currentPage + 1)} disabled={currentPage === data.last_page} className="px-3 py-1 border border-gray-300 rounded-md text-sm font-medium text-gray-700 hover:bg-gray-50 disabled:opacity-50">Próxima</button>
          </div>
        </div>
      )}

      {showModal && viewingInvoice && (
        <div className="fixed inset-0 z-50 overflow-y-auto">
          <div className="flex min-h-full items-center justify-center p-4">
            <div className="fixed inset-0 bg-gray-500 bg-opacity-75" onClick={() => { setShowModal(false); setViewingInvoice(null); }} />
            <div className="relative w-full max-w-2xl bg-white rounded-xl shadow-xl max-h-[80vh] overflow-y-auto">
              <div className="p-6 border-b border-gray-200 flex items-center justify-between">
                <h2 className="text-xl font-semibold text-gray-900">Fatura {viewingInvoice.invoice_number}</h2>
                <button onClick={() => { setShowModal(false); setViewingInvoice(null); }} className="text-gray-400 hover:text-gray-500">
                  <i className="fas fa-times w-6 h-6" />
                </button>
              </div>
              <div className="p-6 space-y-4">
                <div className="grid grid-cols-2 gap-4">
                  <div><p className="text-sm text-gray-500">Aluno</p><p className="font-medium">{viewingInvoice.student?.name}</p></div>
                  <div><p className="text-sm text-gray-500">Email</p><p className="font-medium">{viewingInvoice.student?.email}</p></div>
                  <div><p className="text-sm text-gray-500">Emissão</p><p className="font-medium">{viewingInvoice.issue_date ? new Date(viewingInvoice.issue_date).toLocaleDateString("pt-BR") : "-"}</p></div>
                  <div><p className="text-sm text-gray-500">Vencimento</p><p className="font-medium">{new Date(viewingInvoice.due_date).toLocaleDateString("pt-BR")}</p></div>
                  <div><p className="text-sm text-gray-500">Subtotal</p><p className="font-medium">{formatCurrency(viewingInvoice.subtotal)}</p></div>
                  <div><p className="text-sm text-gray-500">Desconto</p><p className="font-medium">{formatCurrency(viewingInvoice.discount_total)}</p></div>
                  <div><p className="text-sm text-gray-500">Taxa</p><p className="font-medium">{formatCurrency(viewingInvoice.tax_total)}</p></div>
                  <div><p className="text-sm text-gray-500">Total</p><p className="font-medium text-xl text-primary-600">{formatCurrency(viewingInvoice.total)}</p></div>
                  <div className="col-span-2"><p className="text-sm text-gray-500">Pago</p><p className="font-medium text-green-600 text-xl">{formatCurrency(viewingInvoice.paid_amount)}</p></div>
                  <div className="col-span-2"><p className="text-sm text-gray-500">Saldo</p><p className="font-medium text-red-600 text-xl">{formatCurrency(viewingInvoice.balance)}</p></div>
                </div>
                {viewingInvoice.items && viewingInvoice.items.length > 0 && (
                  <div>
                    <h3 className="font-medium mb-2">Itens</h3>
                    <div className="overflow-x-auto">
                      <table className="min-w-full divide-y divide-gray-200">
                        <thead><tr><th className="px-4 py-2 text-left text-xs font-medium text-gray-500">Descrição</th><th className="px-4 py-2 text-right text-xs font-medium text-gray-500">Qtd</th><th className="px-4 py-2 text-right text-xs font-medium text-gray-500">Unitário</th><th className="px-4 py-2 text-right text-xs font-medium text-gray-500">Total</th></tr></thead>
                        <tbody>
                          {viewingInvoice.items.map((item) => (
                            <tr key={item.id}><td className="px-4 py-2">{item.description}</td><td className="px-4 py-2 text-right">{item.quantity}</td><td className="px-4 py-2 text-right">{formatCurrency(item.unit_price)}</td><td className="px-4 py-2 text-right font-medium">{formatCurrency(item.total)}</td></tr>
                          ))}
                        </tbody>
                      </table>
                    </div>
                  </div>
                )}
              </div>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
