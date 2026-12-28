import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge } from "@/components/resource/ui";
import { formatDate, today } from "@/lib/format";
import { ENROLLMENT_STATUS, options } from "@/lib/labels";
import { sources } from "@/lib/sources";

interface Enrollment {
  id: string;
  status: string;
  enrollment_date: string;
  student?: { name: string; student_number: string };
  class_group?: { name: string };
  academic_year?: { name: string };
}

const reason = { name: "reason", label: "Motivo", type: "textarea" as const };

export function EnrollmentsPage() {
  return (
    <ResourcePage<Enrollment>
      title="Matrículas"
      subtitle="Matrícula, transferência e desistência de alunos"
      endpoint="enrollments"
      newLabel="Nova Matrícula"
      searchable
      can={{ create: "students.enroll" }}
      filters={[
        { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups },
        { name: "academic_year_id", label: "Ano letivo", type: "select", source: sources.academicYears },
        { name: "status", label: "Status", type: "select", options: options(ENROLLMENT_STATUS) },
      ]}
      fields={[
        { name: "student_id", label: "Aluno", type: "select", source: sources.students, required: true },
        { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups, required: true },
        { name: "enrollment_date", label: "Data", type: "date", default: today() },
        { name: "previous_school", label: "Escola anterior" },
        { name: "notes", label: "Observações", type: "textarea" },
      ]}
      columns={[
        { header: "Aluno", render: (e) => <><p className="font-medium">{e.student?.name}</p><p className="text-gray-500">{e.student?.student_number}</p></> },
        { header: "Turma", render: (e) => e.class_group?.name },
        { header: "Ano letivo", render: (e) => e.academic_year?.name },
        { header: "Data", render: (e) => formatDate(e.enrollment_date) },
        { header: "Status", render: (e) => <Badge value={e.status} labels={ENROLLMENT_STATUS} /> },
      ]}
      actions={[
        {
          label: "Transferir", permission: "students.transfer", visible: (e) => e.status === "active", url: (e) => `enrollments/${e.id}/transfer`,
          fields: () => [{ name: "new_class_group_id", label: "Nova turma", type: "select", source: sources.classGroups, required: true }, reason],
        },
        { label: "Desistência", danger: true, permission: "students.enroll", visible: (e) => e.status === "active", url: (e) => `enrollments/${e.id}/drop`, fields: () => [reason] },
        {
          label: "Rematricular", permission: "students.enroll", visible: (e) => e.status !== "active", url: (e) => `enrollments/${e.id}/reenroll`,
          fields: () => [{ name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups, required: true }],
        },
      ]}
    />
  );
}
