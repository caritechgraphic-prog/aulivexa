import { useState } from "react";
import { useClassGroupSchedule } from "@/hooks/useTimetable";
import { FieldInput } from "@/components/resource/FieldInput";
import { ResourcePage } from "@/components/resource/ResourcePage";
import { Tabs } from "@/components/resource/Tabs";
import { Card, ErrorBox, Loading, PageHeader } from "@/components/resource/ui";
import { formatDate, today } from "@/lib/format";
import { apiError } from "@/lib/resource";
import { sources } from "@/lib/sources";
import { DAYS_OF_WEEK, type Timetable } from "@/types/timetable";

const DAYS = DAYS_OF_WEEK.map((day) => ({ value: String(day.value), label: day.label }));
/** Um tom por disciplina, só para agrupar visualmente; o nome está sempre escrito. */
const TINTS = ["border-blue-500 bg-blue-50", "border-teal-500 bg-teal-50", "border-amber-500 bg-amber-50", "border-violet-500 bg-violet-50", "border-slate-400 bg-slate-100"];
const dayName = (value: number) => DAYS_OF_WEEK.find((day) => day.value === value)?.label;

function WeekGrid() {
  const [values, setValues] = useState({ class_group_id: "" });
  const { data, isLoading, error } = useClassGroupSchedule(values.class_group_id);
  const days = Object.values(data?.schedule ?? {});
  const ranges = [...new Set(days.flatMap((day) => day.slots.map((slot) => `${slot.start_time} - ${slot.end_time}`)))].sort();
  const subjects = [...new Set(days.flatMap((day) => day.slots.map((slot) => slot.subject)))].sort();
  const tint = (subject: string) => TINTS[Math.min(subjects.indexOf(subject), TINTS.length - 1)];
  return (
    <div className="space-y-6">
      <PageHeader title="Grade semanal" />
      <Card className="p-4 max-w-md">
        <label htmlFor="grid-class" className="block text-sm font-medium text-gray-700 mb-1">Turma</label>
        <FieldInput id="grid-class" values={values} field={{ name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups }} onChange={(value) => setValues({ class_group_id: String(value) })} />
      </Card>
      <ErrorBox message={error ? apiError(error) : null} />
      {isLoading && <Loading />}
      {data && ranges.length === 0 && <p className="text-gray-500">Nenhum horário cadastrado para esta turma.</p>}
      {ranges.length > 0 && (
        <Card className="overflow-x-auto">
          <table className="min-w-full divide-y divide-gray-200 text-sm">
            <thead className="bg-gray-50">
              <tr>
                <th className="px-4 py-3 text-left">Horário</th>
                {DAYS_OF_WEEK.map((day) => <th key={day.value} className="px-4 py-3 text-left">{day.short}</th>)}
              </tr>
            </thead>
            <tbody className="divide-y divide-gray-200">
              {ranges.map((range) => (
                <tr key={range}>
                  <td className="px-4 py-3 font-medium whitespace-nowrap">{range}</td>
                  {days.map((day) => (
                    <td key={day.day} className="px-4 py-3 align-top">
                      {day.slots.filter((slot) => `${slot.start_time} - ${slot.end_time}` === range).map((slot) => (
                        <div key={slot.id} className={`rounded-lg border-l-4 px-3 py-2 ${tint(slot.subject)}`}>
                          <p className="font-semibold text-slate-900">{slot.subject}</p>
                          <p className="text-gray-600">{slot.teacher}</p>
                          <p className="text-gray-500">{slot.classroom}</p>
                        </div>
                      ))}
                    </td>
                  ))}
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </div>
  );
}

export function TimetablesPage() {
  return (
    <Tabs
      tabs={[
        { id: "grade", label: "Grade semanal", content: <WeekGrid /> },
        {
          id: "lista", label: "Lista",
          content: (
            <ResourcePage<Timetable>
              title="Horários" endpoint="timetables" newLabel="Novo Horário"
              can={{ create: "timetables.create", edit: "timetables.edit", delete: "timetables.delete" }}
              filters={[
                { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups },
                { name: "classroom_id", label: "Sala", type: "select", source: sources.classrooms },
                { name: "day_of_week", label: "Dia", type: "select", options: DAYS },
              ]}
              fields={[
                { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups, required: true },
                { name: "course_offering_id", label: "Disciplina", type: "select", source: sources.offerings, required: true, when: (v) => !!v.class_group_id },
                { name: "teacher_id", label: "Professor", type: "select", source: sources.teachers, required: true },
                { name: "classroom_id", label: "Sala", type: "select", source: sources.classrooms, required: true },
                { name: "day_of_week", label: "Dia", type: "select", options: DAYS, required: true },
                { name: "start_time", label: "Início", type: "time", required: true },
                { name: "end_time", label: "Fim", type: "time", required: true },
                { name: "effective_from", label: "Válido desde", type: "date", required: true, default: today() },
                { name: "effective_until", label: "Válido até", type: "date" },
                { name: "notes", label: "Observações", type: "textarea" },
              ]}
              columns={[
                { header: "Turma", render: (t) => t.class_group?.name },
                { header: "Disciplina", render: (t) => t.course_offering?.subject?.name },
                { header: "Professor", render: (t) => t.teacher?.name },
                { header: "Sala", render: (t) => t.classroom?.name },
                { header: "Dia", render: (t) => dayName(t.day_of_week) },
                { header: "Horário", render: (t) => `${t.start_time} - ${t.end_time}` },
                { header: "Validade", render: (t) => `${formatDate(t.effective_from)}${t.effective_until ? ` a ${formatDate(t.effective_until)}` : ""}` },
              ]}
            />
          ),
        },
      ]}
    />
  );
}
