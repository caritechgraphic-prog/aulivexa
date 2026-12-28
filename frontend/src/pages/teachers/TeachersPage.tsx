import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge, Person } from "@/components/resource/ui";
import { formatDate } from "@/lib/format";
import { GENDER, options, TEACHER_STATUS } from "@/lib/labels";
import { sources } from "@/lib/sources";

interface Teacher {
  id: string;
  employee_number: string;
  hire_date: string;
  department?: string;
  specialization?: string;
  status: string;
  user?: { name: string; email: string; phone?: string };
}

export function TeachersPage() {
  return (
    <ResourcePage<Teacher>
      title="Professores"
      subtitle="Gerencie os professores da instituição"
      endpoint="teachers"
      newLabel="Novo Professor"
      searchable
      can={{ create: "teachers.create", edit: "teachers.edit", delete: "teachers.delete" }}
      filters={[{ name: "status", label: "Status", type: "select", options: options(TEACHER_STATUS) }]}
      formRow={(teacher) => ({ ...teacher.user, ...teacher })}
      fields={[
        { name: "name", label: "Nome", required: true },
        { name: "email", label: "Email", type: "email", required: true },
        { name: "employee_number", label: "Nº de funcionário", required: true },
        { name: "hire_date", label: "Data de contratação", type: "date", required: true },
        { name: "phone", label: "Telefone", type: "tel" },
        { name: "birth_date", label: "Data de nascimento", type: "date" },
        { name: "gender", label: "Género", type: "select", options: options(GENDER) },
        { name: "department", label: "Departamento" },
        { name: "qualification", label: "Qualificação" },
        { name: "specialization", label: "Especialização" },
        { name: "branch_id", label: "Filial", type: "select", source: sources.branches, createOnly: true },
        { name: "status", label: "Status", type: "select", options: options(TEACHER_STATUS), required: true, default: "active" },
        { name: "password", label: "Senha inicial", type: "password", createOnly: true, hint: "Vazio: o professor define-a em \"Esqueceu a senha?\"" },
        { name: "address", label: "Endereço", type: "textarea" },
      ]}
      columns={[
        { header: "Nº", render: (t) => t.employee_number },
        { header: "Professor", render: (t) => <Person name={t.user?.name} detail={t.user?.email} /> },
        { header: "Telefone", render: (t) => t.user?.phone },
        { header: "Departamento", render: (t) => t.department },
        { header: "Especialização", render: (t) => t.specialization },
        { header: "Contratação", render: (t) => formatDate(t.hire_date) },
        { header: "Status", render: (t) => <Badge value={t.status} labels={TEACHER_STATUS} /> },
      ]}
    />
  );
}
