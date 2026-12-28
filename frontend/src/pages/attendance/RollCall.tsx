import { useState } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { FieldInput } from "@/components/resource/FieldInput";
import type { Field, FormValues } from "@/components/resource/fields";
import { Card, ErrorBox, inputClass, Loading, PageHeader, primaryButton } from "@/components/resource/ui";
import { today } from "@/lib/format";
import { ATTENDANCE_STATUS, options } from "@/lib/labels";
import { apiError, fetchList } from "@/lib/resource";
import { sources } from "@/lib/sources";
import { api } from "@/services/api";

const FIELDS: Field[] = [
  { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups },
  { name: "course_offering_id", label: "Disciplina", type: "select", source: sources.offerings },
  { name: "date", label: "Data", type: "date" },
];

/** Chamada: presença de toda a turma numa disciplina e data. */
export function RollCall() {
  const queryClient = useQueryClient();
  const [values, setValues] = useState<FormValues>({ class_group_id: "", course_offering_id: "", date: today() });
  const [marks, setMarks] = useState<Record<string, string>>({});
  const [error, setError] = useState<string | null>(null);
  const [message, setMessage] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const { class_group_id, course_offering_id, date } = values as Record<string, string>;
  const ready = !!class_group_id && !!course_offering_id && !!date;

  const students = useQuery({
    queryKey: ["roll-call", class_group_id, course_offering_id, date],
    queryFn: async () => {
      const [enrollments, saved] = await Promise.all([
        fetchList<{ id: string; student: { name: string } }>("enrollments", { class_group_id, status: "active", per_page: 200 }),
        fetchList<{ academic_enrollment_id: string; status: string }>("attendances", { course_offering_id, date_from: date, date_to: date, per_page: 100 }),
      ]);
      const known = new Map(saved.data.map((item) => [item.academic_enrollment_id, item.status]));
      return enrollments.data.map(({ id, student }) => ({ id, name: student.name, status: known.get(id) ?? "present" }));
    },
    enabled: ready,
  });

  const change = (name: string, value: FormValues[string]) => {
    setValues((prev) => ({ ...prev, [name]: value, ...(name === "class_group_id" ? { course_offering_id: "" } : {}) }));
    setMarks({});
    setMessage(null);
  };

  const save = async () => {
    setSaving(true);
    setError(null);
    try {
      const records = students.data!.map(({ id, status }) => ({ academic_enrollment_id: id, status: marks[id] ?? status }));
      const { data } = await api.post<{ message: string }>("/v1/attendances/bulk", { course_offering_id, date, records });
      setMessage(data.message);
      await queryClient.invalidateQueries();
    } catch (err) {
      setError(apiError(err));
    } finally {
      setSaving(false);
    }
  };

  return (
    <div className="space-y-6">
      <PageHeader title="Fazer chamada" subtitle="Todos começam como presentes; altere só quem faltou" />
      <ErrorBox message={error ?? (students.error ? apiError(students.error) : null)} />
      {message && <div role="status" className="bg-green-50 text-green-700 p-3 rounded-lg text-sm">{message}</div>}
      <Card className="p-4 grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
        {FIELDS.map((field) => (
          <div key={field.name}>
            <label htmlFor={`roll-${field.name}`} className="block text-sm font-medium text-gray-700 mb-1">{field.label}</label>
            <FieldInput id={`roll-${field.name}`} field={field} values={values} onChange={(value) => change(field.name, value)} />
          </div>
        ))}
      </Card>
      {students.isLoading && ready && <Loading />}
      {students.data && (
        <Card className="p-6 space-y-3">
          {students.data.map(({ id, name, status }) => (
            <div key={id} className="flex items-center justify-between gap-4">
              <span className="text-sm text-gray-900">{name}</span>
              <select aria-label={`Presença de ${name}`} value={marks[id] ?? status} onChange={(e) => setMarks((prev) => ({ ...prev, [id]: e.target.value }))} className={`${inputClass} max-w-xs`}>
                {options(ATTENDANCE_STATUS).map((option) => <option key={option.value} value={option.value}>{option.label}</option>)}
              </select>
            </div>
          ))}
          {students.data.length === 0
            ? <p className="text-gray-500">A turma não tem alunos matriculados.</p>
            : <button type="button" onClick={save} disabled={saving} className={primaryButton}>{saving ? "Salvando..." : "Salvar chamada"}</button>}
        </Card>
      )}
    </div>
  );
}
