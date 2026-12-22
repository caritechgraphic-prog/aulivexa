import { useState } from "react";
import { useTimetables, useDeleteTimetable } from "@/hooks/useTimetable";
import { useClassGroupSchedule } from "@/hooks/useTimetable";
import type { TimetableFilters, DaySchedule } from "@/types/timetable";
import { DAYS_OF_WEEK } from "@/types/timetable";

export function TimetablesPage() {
  const [filters, setFilters] = useState<TimetableFilters>({
    class_group_id: "",
    teacher_id: "",
    classroom_id: "",
    day_of_week: undefined,
    per_page: 50,
    page: 1,
  });
  const [viewMode, setViewMode] = useState<"list" | "grid">("list");
  const [selectedClassGroupId, setSelectedClassGroupId] = useState<string>("");

  const { data, isLoading, error, refetch } = useTimetables(filters);
  const { data: classGroupSchedule, isLoading: scheduleLoading } = useClassGroupSchedule(
    selectedClassGroupId
  );
  const deleteMutation = useDeleteTimetable();

  const handleDelete = (id: string) => {
    if (confirm("Tem certeza que deseja excluir este horário?")) {
      deleteMutation.mutate(id);
    }
  };

  const getDayName = (day: number) => DAYS_OF_WEEK.find((d) => d.value === day)?.label || "";
  const getDayShort = (day: number) => DAYS_OF_WEEK.find((d) => d.value === day)?.short || "";

  if (isLoading) return <div className="flex items-center justify-center h-64"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>;
  if (error) return <div className="text-red-600 p-4">Erro ao carregar horários</div>;

  return (
    <div className="p-6">
      <div className="mb-6 flex justify-between items-center">
        <h1 className="text-2xl font-bold text-gray-900">Horários</h1>
        <div className="flex items-center space-x-4">
          <div className="flex space-x-2">
            <button
              onClick={() => setViewMode("list")}
              className={`px-3 py-1 text-sm rounded-md ${
                viewMode === "list"
                  ? "bg-blue-600 text-white"
                  : "bg-gray-100 text-gray-700 hover:bg-gray-200"
              }`}
            >
              <i className="fas fa-list mr-1" />
              Lista
            </button>
            <button
              onClick={() => setViewMode("grid")}
              className={`px-3 py-1 text-sm rounded-md ${
                viewMode === "grid"
                  ? "bg-blue-600 text-white"
                  : "bg-gray-100 text-gray-700 hover:bg-gray-200"
              }`}
            >
              <i className="fas fa-th mr-1" />
              Grade
            </button>
          </div>
        </div>
      </div>

      <div className="mb-6 bg-white rounded-lg shadow p-4">
        <div className="grid grid-cols-1 md:grid-cols-4 gap-4 mb-4">
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Turma</label>
            <select
              value={filters.class_group_id}
              onChange={(e) => setFilters({ ...filters, class_group_id: e.target.value })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todas</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Professor</label>
            <select
              value={filters.teacher_id}
              onChange={(e) => setFilters({ ...filters, teacher_id: e.target.value })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Sala</label>
            <select
              value={filters.classroom_id}
              onChange={(e) => setFilters({ ...filters, classroom_id: e.target.value })}
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todas</option>
            </select>
          </div>
          <div>
            <label className="block text-sm font-medium text-gray-700 mb-1">Dia da Semana</label>
            <select
              value={filters.day_of_week || ""}
              onChange={(e) =>
                setFilters({ ...filters, day_of_week: e.target.value ? parseInt(e.target.value) : undefined })
              }
              className="w-full px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Todos</option>
              {DAYS_OF_WEEK.map((day) => (
                <option key={day.value} value={day.value}>
                  {day.label}
                </option>
              ))}
            </select>
          </div>
        </div>
        <div className="flex justify-end">
          <button
            onClick={() => refetch()}
            className="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700 transition-colors"
          >
            <i className="fas fa-filter mr-2" />
            Filtrar
          </button>
        </div>
      </div>

      {viewMode === "list" && (
        <div className="bg-white rounded-lg shadow overflow-hidden">
          {data?.data.length === 0 ? (
            <div className="p-8 text-center text-gray-500">Nenhum horário encontrado</div>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full">
                <thead className="bg-gray-50">
                  <tr>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Turma
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Disciplina
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Professor
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Sala
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Dia
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Horário
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Período
                    </th>
                    <th className="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                      Ações
                    </th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-gray-200">
                  {data?.data.map((timetable) => (
                    <tr key={timetable.id} className="hover:bg-gray-50">
                      <td className="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                        {timetable.class_group?.name || "N/A"}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                        {timetable.course_offering?.subject?.name || "N/A"}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {timetable.teacher?.name || "N/A"}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {timetable.classroom?.name || "N/A"}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {getDayName(timetable.day_of_week)}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {timetable.start_time} - {timetable.end_time}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                        {new Date(timetable.effective_from).toLocaleDateString("pt-BR")}
                        {timetable.effective_until && (
                          <>
                            " - "
                            {new Date(timetable.effective_until).toLocaleDateString("pt-BR")}
                          </>
                        )}
                      </td>
                      <td className="px-6 py-4 whitespace-nowrap text-sm font-medium">
                        <button
                          onClick={() => handleDelete(timetable.id)}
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
      )}

      {viewMode === "grid" && (
        <div className="space-y-6">
          <div className="bg-white rounded-lg shadow p-4">
            <label className="block text-sm font-medium text-gray-700 mb-2">
              Selecione a turma para ver a grade horária:
            </label>
            <select
              value={selectedClassGroupId}
              onChange={(e) => setSelectedClassGroupId(e.target.value)}
              className="w-full md:w-1/3 px-3 py-2 border border-gray-300 rounded-md focus:outline-none focus:ring-2 focus:ring-blue-500"
            >
              <option value="">Selecione uma turma...</option>
              {data?.data
                .filter((t, i, arr) => arr.findIndex((t2) => t2.class_group_id === t.class_group_id) === i)
                .map((t) => (
                  <option key={t.class_group_id} value={t.class_group_id}>
                    {t.class_group?.name || t.class_group_id}
                  </option>
                ))}
            </select>
          </div>

          {selectedClassGroupId && (
            <div className="bg-white rounded-lg shadow overflow-hidden">
              {scheduleLoading ? (
                <div className="p-8 text-center"><i className="fas fa-spinner fa-spin text-3xl text-primary-500" /></div>
              ) : classGroupSchedule && Object.keys(classGroupSchedule.schedule).length > 0 ? (
                <div className="overflow-x-auto">
                  <table className="w-full min-w-[800px]">
                    <thead className="bg-gray-50">
                      <tr>
                        <th className="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider w-32">
                          Horário
                        </th>
                        {DAYS_OF_WEEK.map((day) => (
                          <th
                            key={day.value}
                            className="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider"
                          >
                            {day.short}
                          </th>
                        ))}
                      </tr>
                    </thead>
                    <tbody className="divide-y divide-gray-200">
                      {(() => {
                        const allSlots = new Set<string>();
                        Object.values(classGroupSchedule.schedule).forEach((day: DaySchedule) => {
                          day.slots.forEach((slot) => {
                            allSlots.add(`${slot.start_time}-${slot.end_time}`);
                          });
                        });
                        return Array.from(allSlots).sort();
                      })().map((timeRange) => {
                        const [startTime, endTime] = timeRange.split("-");
                        return (
                          <tr key={timeRange} className="hover:bg-gray-50">
                            <td className="px-4 py-3 text-sm font-medium text-gray-900 w-32">
                              {startTime} - {endTime}
                            </td>
                            {DAYS_OF_WEEK.map((day) => {
                              const daySchedule = classGroupSchedule.schedule[day.value];
                              const slot = daySchedule?.slots.find(
                                (s) => s.start_time === startTime && s.end_time === endTime
                              );
                              return (
                                <td
                                  key={day.value}
                                  className="px-2 py-2 text-center align-top min-h-[80px]"
                                >
                                  {slot ? (
                                    <div className="bg-blue-50 border border-blue-200 rounded p-2 text-xs">
                                      <div className="font-medium text-blue-900">{slot.subject}</div>
                                      <div className="text-blue-700">{slot.teacher}</div>
                                      <div className="text-blue-600">{slot.classroom}</div>
                                    </div>
                                  ) : (
                                    <div className="h-full" />
                                  )}
                                </td>
                              );
                            })}
                          </tr>
                        );
                      })}
                    </tbody>
                  </table>
                </div>
              ) : (
                <div className="p-8 text-center text-gray-500">
                  Nenhum horário cadastrado para esta turma
                </div>
              )}
            </div>
          )}
        </div>
      )}
    </div>
  );
}
