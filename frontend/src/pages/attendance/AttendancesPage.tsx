import { useState } from "react";
import { useAttendances, useDeleteAttendance, useJustifyAttendance } from "@/hooks/useAttendance";
import { useAttendanceDisciplines, useDeleteAttendanceDiscipline, useResolveAttendanceDiscipline } from "@/hooks/useAttendance";
import { useCreateAttendance } from "@/hooks/useAttendance";
import type { AttendanceStatus, AttendanceDisciplineFilters } from "@/types/attendance";

const STATUS_LABELS: Record<AttendanceStatus, string> = {
  present: "Presente",
  absent: "Ausente",
  late: "Atrasado",
  justified_absent: "Ausência Justificada",
  excused: "Dispensado",
};

const STATUS_COLORS: Record<AttendanceStatus, string> = {
  present: "bg-green-100 text-green-800",
  absent: "bg-red-100 text-red-800",
  late: "bg-yellow-100 text-yellow-800",
  justified_absent: "bg-blue-100 text-blue-800",
  excused: "bg-purple-100 text-purple-800",
};

export function AttendancesPage() {
  const [filters, setFilters] = useState({
    date_from: "",
    date_to: "",
    status: "" as AttendanceStatus | "",
    per_page: 20,
    page: 1,
  });

  const { data, isLoading, error, refetch } = useAttendances(filters);
  const deleteMutation = useDeleteAttendance();
  const justifyMutation = useJustifyAttendance();

  const handleDelete = (id: string) => {
    if (confirm("Tem certeza que deseja excluir este registro de presença?")) {
      deleteMutation.mutate(id);
    }
  };

  const handleJustify = (id: string) => {
    const justification = prompt("Digite a justificativa:");
    if (justification) {
      justifyMutation.mutate({ id, data: { justification } });
    }
  };

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar presenças</div>;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-900">Presenças</h1>
      </div>

      <div className="mb-6 bg-white rounded-lg shadow p-4">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4">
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
            <label className="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select
              value={filters.status}
              onChange={(e) => setFilters({ ...filters, status: e.target.value as AttendanceStatus | "" })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
              <option value="present">Presente</option>
              <option value="absent">Ausente</option>
              <option value="late">Atrasado</option>
              <option value="justified_absent">Ausência Justificada</option>
              <option value="excused">Dispensado</option>
            </select>
          </div>
          <div className="flex items-end">
            <button
              onClick={() => refetch()}
              className="w-full px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
            >
              <i className="fas fa-filter mr-2" />
              Filtrar
            </button>
          </div>
        </div>
      </div>

      <div className="bg-white rounded-lg shadow overflow-hidden">
        {data?.data.length === 0 ? (
          <div className="p-8 text-center text-gray-500">Nenhum registro de presença encontrado</div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full">
              <thead className="bg-gray-50">
                <tr>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Aluno
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Disciplina
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Data
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Status
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Professor
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Justificativa
                  </th>
                  <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                    Ações
                  </th>
                </tr>
              </thead>
              <tbody className="divide-y divide-gray-200">
                {data?.data.map((attendance) => (
                  <tr key={attendance.id} className="hover:bg-gray-50">
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="text-sm font-medium text-gray-900">
                        {attendance.academic_enrollment?.student?.name || "N/A"}
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <div className="text-sm text-gray-900">
                        {attendance.course_offering?.subject?.name || "N/A"}
                      </div>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                      {new Date(attendance.date).toLocaleDateString("pt-BR")}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap">
                      <span
                        className={`inline-flex px-2 py-1 text-xs font-semibold rounded-full ${
                          STATUS_COLORS[attendance.status]
                        }`}
                      >
                        {STATUS_LABELS[attendance.status]}
                      </span>
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                      {attendance.teacher?.name || "N/A"}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500 max-w-xs truncate">
                      {attendance.justification || "-"}
                    </td>
                    <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                      <button
                        onClick={() => handleJustify(attendance.id)}
                        disabled={attendance.status !== "absent" || justifyMutation.isPending}
                        className="inline-flex items-center text-blue-600 hover:text-blue-900 mr-3 disabled:text-gray-400"
                      >
                        <i className="fas fa-gavel w-4 h-4 mr-1" />
                        Justificar
                      </button>
                      <button
                        onClick={() => handleDelete(attendance.id)}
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
                onClick={() => setFilters({ ...filters, page: filters.page - 1 })}
                disabled={filters.page === 1}
                className="px-3 py-1 border border-gray-300 rounded-md text-sm disabled:opacity-50"
              >
                Anterior
              </button>
              <span className="px-3 py-1 text-sm text-gray-700">
                Página {filters.page} de {data.last_page}
              </span>
              <button
                onClick={() => setFilters({ ...filters, page: filters.page + 1 })}
                disabled={filters.page === data.last_page}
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
