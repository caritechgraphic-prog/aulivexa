import { useState } from "react";
import { useAttendanceDisciplines, useDeleteAttendanceDiscipline, useResolveAttendanceDiscipline } from "@/hooks/useAttendance";
import type { DisciplineType, DisciplineSeverity, AttendanceDisciplineFilters } from "@/types/attendance";

const TYPE_LABELS: Record<DisciplineType, string> = {
  warning: "Advertência",
  detention: "Detenção",
  suspension: "Suspensão",
  expulsion: "Expulsão",
  other: "Outro",
};

const SEVERITY_LABELS: Record<DisciplineSeverity, string> = {
  low: "Baixa",
  medium: "Média",
  high: "Alta",
  critical: "Crítica",
};

const SEVERITY_COLORS: Record<DisciplineSeverity, string> = {
  low: "bg-green-100 text-green-800",
  medium: "bg-yellow-100 text-yellow-800",
  high: "bg-orange-100 text-orange-800",
  critical: "bg-red-100 text-red-800",
};

const TYPE_COLORS: Record<DisciplineType, string> = {
  warning: "bg-blue-100 text-blue-800",
  detention: "bg-purple-100 text-purple-800",
  suspension: "bg-orange-100 text-orange-800",
  expulsion: "bg-red-100 text-red-800",
  other: "bg-gray-100 text-gray-800",
};

export function AttendanceDisciplinesPage() {
  const [filters, setFilters] = useState<AttendanceDisciplineFilters>({
    date_from: "",
    date_to: "",
    type: "",
    severity: "",
    resolved: undefined,
    per_page: 20,
    page: 1,
  });

  const { data, isLoading, error, refetch } = useAttendanceDisciplines(filters);
  const deleteMutation = useDeleteAttendanceDiscipline();
  const resolveMutation = useResolveAttendanceDiscipline();

  const handleDelete = (id: string) => {
    if (confirm("Tem certeza que deseja excluir este registro disciplinar?")) {
      deleteMutation.mutate(id);
    }
  };

  const handleResolve = (id: string) => {
    const actionTaken = prompt("Digite a ação tomada:");
    if (actionTaken) {
      const notes = prompt("Observações (opcional):") || "";
      resolveMutation.mutate({ id, data: { action_taken: actionTaken, notes } });
    }
  };

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar registros disciplinares</div>;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-900">Registros Disciplinares</h1>
      </div>

      <div className="mb-6 bg-white rounded-lg shadow p-4">
        <div className="grid grid-cols-1 md:grid-cols-5 gap-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Data Inicial</label>
            <input
              type="date"
              value={filters.date_from}
              onChange={(e) => setFilters({ ...filters, date_from: e.target.value })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Data Final</label>
            <input
              type="date"
              value={filters.date_to}
              onChange={(e) => setFilters({ ...filters, date_to: e.target.value })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Tipo</label>
            <select
              value={filters.type}
              onChange={(e) => setFilters({ ...filters, type: e.target.value as DisciplineType | "" })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
              <option value="warning">Advertência</option>
              <option value="detention">Detenção</option>
              <option value="suspension">Suspensão</option>
              <option value="expulsion">Expulsão</option>
              <option value="other">Outro</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Gravidade</label>
            <select
              value={filters.severity}
              onChange={(e) => setFilters({ ...filters, severity: e.target.value as DisciplineSeverity | "" })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todas</option>
              <option value="low">Baixa</option>
              <option value="medium">Média</option>
              <option value="high">Alta</option>
              <option value="critical">Crítica</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select
              value={filters.resolved !== undefined ? String(filters.resolved) : ""}
              onChange={(e) =>
                setFilters({
                  ...filters,
                  resolved: e.target.value === "" ? undefined : e.target.value === "true",
                })
              }
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
              <option value="false">Pendente</option>
              <option value="true">Resolvido</option>
            </select>
          </div>
        </div>
        <div className="mt-4 flex justify-end">
          <button
            onClick={() => refetch()}
            className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
          >
            <i className="fas fa-filter mr-2" />
            Filtrar
          </button>
        </div>
      </div>

      <div className="bg-white rounded-lg shadow overflow-hidden">
        {data?.data.length === 0 ? (
          <div className="p-8 text-center text-gray-500">Nenhum registro disciplinar encontrado</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-gray-50">
                <tr>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Aluno
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Data
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Tipo
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Gravidade
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Descrição
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Reportado por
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
                {data?.data.map((discipline) => (
                  <tr key={discipline.id} className="hover:bg-gray-50">
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="text-sm font-medium text-gray-900">
                        {discipline.student?.name || "N/A"}
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                      {new Date(discipline.date).toLocaleDateString("pt-BR")}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <span
                        className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${TYPE_COLORS[discipline.type]}`}
                      >
                        {TYPE_LABELS[discipline.type]}
                      </span>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <span
                        className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${SEVERITY_COLORS[discipline.severity]}`}
                      >
                        {SEVERITY_LABELS[discipline.severity]}
                      </span>
                    </td>
                    <td className="px-6 py-4 text-sm text-gray-900 max-w-xs truncate">
                      {discipline.description}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                      {discipline.reported_by_user?.name || "N/A"}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      {discipline.resolved_at ? (
                        <span className="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">
                          Resolvido
                        </span>
                      ) : (
                        <span className="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                          Pendente
                        </span>
                      )}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                      {!discipline.resolved_at && (
                        <button
                          onClick={() => handleResolve(discipline.id)}
                          disabled={resolveMutation.isPending}
                          className="inline-flex items-center text-green-600 hover:text-green-900 mr-3 disabled:text-gray-400"
                        >
                          <i className="fas fa-check-circle w-4 h-4 mr-1" />
                          Resolver
                        </button>
                      )}
                      <button
                        onClick={() => handleDelete(discipline.id)}
                        disabled={deleteMutation.isPending}
                        className="inline-flex items-center text-red-600 hover:text-red-900 disabled:text-gray-400"
                      >
                        <i className="fas fa-trash w-4 h-4 mr-1" />
                        Excluir
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        {data && data.last_page > 1 && (
          <div className="px-6 py-4 border-t border-gray-200 flex justify-center">
            <nav className="flex items-center space-x-2">
              <button
                onClick={() => setFilters({ ...filters, page: (filters.page ?? 1) - 1 })}
                disabled={(filters.page ?? 1) === 1}
                className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
              >
                Anterior
              </button>
              <span className="px-3 py-1 text-sm text-gray-700">
                Página {filters.page ?? 1} de {data.last_page}
              </span>
              <button
                onClick={() => setFilters({ ...filters, page: (filters.page ?? 1) + 1 })}
                disabled={(filters.page ?? 1) === data.last_page}
                className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
              >
                Próxima
              </button>
            </nav>
          </div>
        )}
      </div>
    </div>
  );
}
