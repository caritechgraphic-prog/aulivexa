import { ResourcePage } from "@/components/resource/ResourcePage";
import { useAuth } from "@/contexts/AuthContext";
import { Badge, Person } from "@/components/resource/ui";
import type { Field } from "@/components/resource/fields";
import { formatDate } from "@/lib/format";
import { GENDER, options, STUDENT_STATUS } from "@/lib/labels";
import { sources } from "@/lib/sources";

interface Student {
  id: string;
  name: string;
  email: string;
  phone?: string;
  birth_date?: string;
  student_number: string;
  status: string;
  class_group?: { name: string } | null;
  guardians?: { id: string; name: string; relationship: string; phone?: string }[];
}

const guardianFields = (prefix = ""): Field[] => [
  { name: `${prefix}name`, label: "Nome do encarregado", required: !prefix },
  { name: `${prefix}relationship`, label: "Parentesco", default: prefix ? "" : "pai/mãe", required: !prefix },
  { name: `${prefix}phone`, label: "Telefone do encarregado", type: "tel" },
  { name: `${prefix}email`, label: "Email do encarregado", type: "email" },
  { name: `${prefix}user_id`, label: "Conta do encarregado", type: "select", source: sources.parents, hint: "Dá acesso aos dados do aluno. Crie a conta em Utilizadores." },
];

const fields: Field[] = [
  { name: "name", label: "Nome", required: true },
  { name: "email", label: "Email", type: "email", required: true },
  { name: "student_number", label: "Nº de aluno", hint: "Vazio na criação: gerado automaticamente" },
  { name: "phone", label: "Telefone", type: "tel" },
  { name: "birth_date", label: "Data de nascimento", type: "date" },
  { name: "gender", label: "Género", type: "select", options: options(GENDER) },
  { name: "document_type", label: "Tipo de documento" },
  { name: "document_number", label: "Número do documento" },
  { name: "address", label: "Endereço", type: "textarea" },
  { name: "status", label: "Status", type: "select", options: options(STUDENT_STATUS), required: true, editOnly: true },
  { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups, createOnly: true },
  { name: "password", label: "Senha inicial", type: "password", createOnly: true, hint: "Vazio: o aluno define-a em \"Esqueceu a senha?\"" },
  ...guardianFields("guardian_").map((field) => ({ ...field, createOnly: true })),
];

function withGuardian(payload: Record<string, unknown>, editing: boolean) {
  if (editing) return payload;
  const entries = Object.entries(payload);
  const guardian = Object.fromEntries(entries.filter(([key]) => key.startsWith("guardian_")).map(([key, value]) => [key.slice(9), value]));
  const student = Object.fromEntries(entries.filter(([key]) => !key.startsWith("guardian_")));
  return guardian.name ? { ...student, guardians: [{ relationship: "encarregado", ...guardian }] } : student;
}

export function StudentsPage() {
  const { hasModule } = useAuth();
  return (
    <ResourcePage<Student>
      title="Alunos"
      subtitle="Gerencie os alunos da instituição"
      endpoint="students"
      newLabel="Novo Aluno"
      searchable
      can={{ create: "students.create", edit: "students.edit", delete: "students.delete" }}
      filters={[
        { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups },
        { name: "status", label: "Status", type: "select", options: options(STUDENT_STATUS) },
      ]}
      fields={fields}
      transform={withGuardian}
      columns={[
        { header: "Nº", render: (s) => s.student_number },
        { header: "Aluno", render: (s) => <Person name={s.name} detail={s.email} /> },
        { header: "Turma", render: (s) => s.class_group?.name },
        { header: "Encarregados", render: (s) => s.guardians?.map((g) => `${g.name} (${g.relationship})`).join(", ") || "-" },
        { header: "Nascimento", render: (s) => formatDate(s.birth_date) },
        { header: "Status", render: (s) => <Badge value={s.status} labels={STUDENT_STATUS} /> },
      ]}
      detail={(s) => ({
        title: s.name,
        subtitle: `${s.student_number} · ${s.class_group?.name ?? "Sem turma"}`,
        status: <Badge value={s.status} labels={STUDENT_STATUS} />,
        items: [
          ["Nascimento", formatDate(s.birth_date)],
          ["Email", s.email],
          ["Telefone", s.phone],
          ...(s.guardians ?? []).map((g): [string, string] => [`Encarregado (${g.relationship})`, [g.name, g.phone].filter(Boolean).join(" · ")]),
        ],
      })}
      actions={[
        {
          label: "Matricular", permission: "students.enroll", visible: (s) => !s.class_group && hasModule("enrollments"),
          url: (s) => `students/${s.id}/enroll`,
          fields: () => [{ name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups, required: true }],
        },
        { label: "Encarregado", permission: "students.edit", url: (s) => `students/${s.id}/guardians`, fields: () => guardianFields() },
      ]}
    />
  );
}
