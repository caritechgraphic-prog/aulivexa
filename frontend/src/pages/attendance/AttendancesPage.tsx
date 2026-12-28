import { ResourcePage } from "@/components/resource/ResourcePage";
import { Tabs } from "@/components/resource/Tabs";
import { Badge } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { formatDate } from "@/lib/format";
import { ATTENDANCE_STATUS, options } from "@/lib/labels";
import { sources } from "@/lib/sources";
import { RollCall } from "./RollCall";

interface Attendance {
  id: string;
  date: string;
  status: string;
  justification?: string;
  academic_enrollment?: { student?: { name: string } };
  course_offering?: { subject?: { name: string } };
  teacher?: { name: string };
}

export function AttendancesPage() {
  const { hasPermission } = useAuth();
  const list = (
    <ResourcePage<Attendance>
      title="Presenças"
      endpoint="attendances"
      can={{ edit: "attendance.edit", delete: "attendance.delete" }}
      filters={[
        { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups },
        { name: "status", label: "Status", type: "select", options: options(ATTENDANCE_STATUS) },
        { name: "date_from", label: "De", type: "date" },
        { name: "date_to", label: "Até", type: "date" },
      ]}
      fields={[
        { name: "status", label: "Status", type: "select", options: options(ATTENDANCE_STATUS), required: true },
        { name: "check_in_time", label: "Entrada", type: "time" },
        { name: "check_out_time", label: "Saída", type: "time" },
        { name: "notes", label: "Observações", type: "textarea" },
      ]}
      columns={[
        { header: "Data", render: (a) => formatDate(a.date) },
        { header: "Aluno", render: (a) => a.academic_enrollment?.student?.name },
        { header: "Disciplina", render: (a) => a.course_offering?.subject?.name },
        { header: "Status", render: (a) => <Badge value={a.status} labels={ATTENDANCE_STATUS} /> },
        { header: "Justificação", render: (a) => a.justification },
        { header: "Registrado por", render: (a) => a.teacher?.name },
      ]}
      actions={[
        {
          label: "Justificar", permission: "attendance.justify", visible: (a) => a.status === "absent" || a.status === "late",
          url: (a) => `attendances/${a.id}/justify`,
          fields: () => [{ name: "justification", label: "Justificação", type: "textarea", required: true }],
        },
      ]}
    />
  );
  // A chamada precisa da lista de alunos matriculados.
  return hasPermission("attendance.create") && hasPermission("students.view")
    ? <Tabs tabs={[{ id: "registros", label: "Registros", content: list }, { id: "chamada", label: "Fazer chamada", content: <RollCall /> }]} />
    : list;
}
