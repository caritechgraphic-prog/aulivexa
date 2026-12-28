import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge } from "@/components/resource/ui";
import { formatDate, today } from "@/lib/format";
import { DISCIPLINE_TYPE, options, SEVERITY } from "@/lib/labels";
import { sources } from "@/lib/sources";

interface Discipline {
  id: string;
  date: string;
  type: string;
  severity: string;
  description: string;
  action_taken?: string;
  resolved_at?: string;
  student?: { name: string };
}

export function AttendanceDisciplinesPage() {
  return (
    <ResourcePage<Discipline>
      title="Ocorrências disciplinares"
      endpoint="attendance-disciplines"
      newLabel="Nova Ocorrência"
      can={{ create: "attendance.create", edit: "attendance.edit", delete: "attendance.delete" }}
      editable={(d) => !d.resolved_at}
      filters={[
        { name: "type", label: "Tipo", type: "select", options: options(DISCIPLINE_TYPE) },
        { name: "severity", label: "Gravidade", type: "select", options: options(SEVERITY) },
        { name: "resolved", label: "Situação", type: "select", options: options({ false: "Em aberto", true: "Resolvidas" }) },
      ]}
      fields={[
        { name: "student_id", label: "Aluno", type: "select", source: sources.students, required: true, createOnly: true },
        { name: "date", label: "Data", type: "date", required: true, default: today(), createOnly: true },
        { name: "type", label: "Tipo", type: "select", options: options(DISCIPLINE_TYPE), required: true },
        { name: "severity", label: "Gravidade", type: "select", options: options(SEVERITY), required: true, default: "low" },
        { name: "location", label: "Local" },
        { name: "description", label: "Descrição", type: "textarea", required: true },
      ]}
      columns={[
        { header: "Data", render: (d) => formatDate(d.date) },
        { header: "Aluno", render: (d) => d.student?.name },
        { header: "Tipo", render: (d) => DISCIPLINE_TYPE[d.type as keyof typeof DISCIPLINE_TYPE] },
        { header: "Gravidade", render: (d) => <Badge value={d.severity} labels={SEVERITY} /> },
        { header: "Descrição", render: (d) => d.description },
        { header: "Situação", render: (d) => (d.resolved_at ? `Resolvida: ${d.action_taken}` : <Badge value="Em aberto" tone="yellow" />) },
      ]}
      actions={[
        {
          label: "Resolver", permission: "attendance.edit", visible: (d) => !d.resolved_at, url: (d) => `attendance-disciplines/${d.id}/resolve`,
          fields: () => [{ name: "action_taken", label: "Medida tomada", type: "textarea", required: true }],
        },
      ]}
    />
  );
}
