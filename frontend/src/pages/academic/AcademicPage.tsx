import { ResourcePage } from "@/components/resource/ResourcePage";
import { Tabs } from "@/components/resource/Tabs";
import { Badge } from "@/components/resource/ui";
import type { Field } from "@/components/resource/fields";
import { useAuth } from "@/contexts/AuthContext";
import { formatDate } from "@/lib/format";
import { ACTIVE, options, PERIOD_TYPE, ROOM_TYPE, SHIFT } from "@/lib/labels";
import { sources } from "@/lib/sources";

type Named = { name: string } | null;
interface Item {
  id: string;
  name: string;
  code?: string;
  is_active?: boolean;
  is_current?: boolean;
  start_date: string;
  end_date: string;
  type: string;
  order: number;
  duration_years: number;
  hours_per_week: number;
  capacity: number;
  current_students: number;
  shift?: string;
  email?: string;
  phone?: string;
  is_main?: boolean;
  letter_grade: string;
  min_score: number;
  max_score: number;
  education_level?: Named;
  academic_year?: Named;
  branch?: Named;
  classroom?: Named;
  teacher?: Named;
  subject?: Named;
  class_group?: Named;
}

const manage = { create: "academic.create", edit: "academic.edit", delete: "academic.delete" };
const settings = { create: "academic.manage", edit: "academic.manage", delete: "academic.manage" };
const name: Field = { name: "name", label: "Nome", required: true };
const active: Field = { name: "is_active", label: "Ativo", type: "checkbox", default: true };
const current: Field = { name: "is_current", label: "É o atual", type: "checkbox" };
const description: Field = { name: "description", label: "Descrição", type: "textarea" };
const dates: Field[] = [
  { name: "start_date", label: "Início", type: "date", required: true },
  { name: "end_date", label: "Fim", type: "date", required: true },
];
const level: Field = { name: "education_level_id", label: "Nível de ensino", type: "select", source: sources.educationLevels };
const activeFilter: Field = { name: "is_active", label: "Estado", type: "select", options: options(ACTIVE) };

const nameColumn = { header: "Nome", render: (i: Item) => <span className="font-medium">{i.name}</span> };
const activeColumn = { header: "Estado", render: (i: Item) => <Badge value={i.is_active ? "Ativo" : "Inativo"} tone={i.is_active ? "green" : "gray"} /> };
const datesColumn = { header: "Período", render: (i: Item) => `${formatDate(i.start_date)} a ${formatDate(i.end_date)}` };
const currentColumn = { header: "Atual", render: (i: Item) => (i.is_current ? <Badge value="Atual" tone="green" /> : "-") };

export function AcademicPage() {
  const { hasRole } = useAuth();
  const isAdmin = hasRole("admin") || hasRole("super-admin");
  const tabs = [
    {
      id: "turmas", label: "Turmas",
      content: (
        <ResourcePage<Item>
          title="Turmas" endpoint="class-groups" newLabel="Nova Turma" searchable can={manage}
          filters={[{ name: "academic_year_id", label: "Ano letivo", type: "select", source: sources.academicYears }, activeFilter]}
          fields={[
            name,
            { name: "code", label: "Código" },
            { name: "academic_year_id", label: "Ano letivo", type: "select", source: sources.academicYears, required: true },
            level,
            { name: "academic_program_id", label: "Programa", type: "select", source: sources.programs },
            { name: "capacity", label: "Capacidade", type: "number", required: true, default: "30" },
            { name: "shift", label: "Turno", type: "select", options: options(SHIFT) },
            { name: "room_id", label: "Sala", type: "select", source: sources.classrooms },
            { name: "teacher_id", label: "Diretor de turma", type: "select", source: sources.teachers },
            { name: "branch_id", label: "Filial", type: "select", source: sources.branches },
            active,
          ]}
          columns={[
            nameColumn,
            { header: "Ano letivo", render: (i) => i.academic_year?.name },
            { header: "Alunos", render: (i) => `${i.current_students} / ${i.capacity}` },
            { header: "Turno", render: (i) => SHIFT[i.shift as keyof typeof SHIFT] },
            { header: "Sala", render: (i) => i.classroom?.name },
            { header: "Diretor de turma", render: (i) => i.teacher?.name },
            activeColumn,
          ]}
        />
      ),
    },
    {
      id: "ofertas", label: "Disciplinas por turma",
      content: (
        <ResourcePage<Item>
          title="Disciplinas por turma" subtitle="Que disciplinas cada turma tem e quem as leciona"
          endpoint="course-offerings" newLabel="Atribuir Disciplina" can={manage}
          filters={[{ name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups }]}
          fields={[
            { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups, required: true, createOnly: true },
            { name: "subject_id", label: "Disciplina", type: "select", source: sources.subjects, required: true, createOnly: true },
            { name: "teacher_id", label: "Professor", type: "select", source: sources.teachers },
            active,
          ]}
          columns={[
            { header: "Turma", render: (i) => i.class_group?.name },
            { header: "Disciplina", render: (i) => i.subject?.name },
            { header: "Professor", render: (i) => i.teacher?.name },
            { header: "Horas/semana", render: (i) => i.hours_per_week },
            activeColumn,
          ]}
        />
      ),
    },
    {
      id: "disciplinas", label: "Disciplinas",
      content: (
        <ResourcePage<Item>
          title="Disciplinas" endpoint="subjects" newLabel="Nova Disciplina" searchable can={manage} filters={[activeFilter]}
          fields={[
            name,
            { name: "code", label: "Código", required: true },
            level,
            { name: "credits", label: "Créditos", type: "number", required: true, default: "0" },
            { name: "hours_per_week", label: "Horas por semana", type: "number", required: true, default: "4" },
            description, active,
          ]}
          columns={[
            nameColumn,
            { header: "Código", render: (i) => i.code },
            { header: "Nível", render: (i) => i.education_level?.name },
            { header: "Horas/semana", render: (i) => i.hours_per_week },
            activeColumn,
          ]}
        />
      ),
    },
    {
      id: "anos", label: "Anos letivos",
      content: (
        <ResourcePage<Item>
          title="Anos letivos" endpoint="academic-years" newLabel="Novo Ano Letivo" can={settings}
          fields={[name, ...dates, current]} columns={[nameColumn, datesColumn, currentColumn]}
        />
      ),
    },
    {
      id: "periodos", label: "Períodos",
      content: (
        <ResourcePage<Item>
          title="Períodos de avaliação" endpoint="academic-periods" newLabel="Novo Período" can={manage}
          fields={[
            name,
            { name: "academic_year_id", label: "Ano letivo", type: "select", source: sources.academicYears, required: true },
            { name: "type", label: "Tipo", type: "select", options: options(PERIOD_TYPE), required: true },
            ...dates, current,
          ]}
          columns={[
            nameColumn,
            { header: "Ano letivo", render: (i) => i.academic_year?.name },
            { header: "Tipo", render: (i) => PERIOD_TYPE[i.type as keyof typeof PERIOD_TYPE] },
            datesColumn, currentColumn,
          ]}
        />
      ),
    },
    {
      id: "niveis", label: "Níveis",
      content: (
        <ResourcePage<Item>
          title="Níveis de ensino" endpoint="education-levels" newLabel="Novo Nível" can={manage}
          fields={[name, { name: "order", label: "Ordem", type: "number", required: true, default: "0" }, description, active]}
          columns={[{ header: "Ordem", render: (i) => i.order }, nameColumn, activeColumn]}
        />
      ),
    },
    {
      id: "programas", label: "Programas",
      content: (
        <ResourcePage<Item>
          title="Programas académicos" endpoint="academic-programs" newLabel="Novo Programa" can={manage}
          fields={[name, { ...level, required: true }, { name: "duration_years", label: "Duração (anos)", type: "number", required: true, default: "1" }, description, active]}
          columns={[
            nameColumn,
            { header: "Nível", render: (i) => i.education_level?.name },
            { header: "Duração", render: (i) => `${i.duration_years} ano(s)` },
            activeColumn,
          ]}
        />
      ),
    },
    {
      id: "salas", label: "Salas",
      content: (
        <ResourcePage<Item>
          title="Salas" endpoint="classrooms" newLabel="Nova Sala" can={manage}
          fields={[
            name,
            { name: "code", label: "Código", required: true },
            { name: "capacity", label: "Capacidade", type: "number", required: true, default: "30" },
            { name: "type", label: "Tipo", type: "select", options: options(ROOM_TYPE), required: true, default: "classroom" },
            { name: "building", label: "Edifício" },
            { name: "floor", label: "Andar", type: "number" },
            { name: "branch_id", label: "Filial", type: "select", source: sources.branches },
            active,
          ]}
          columns={[
            nameColumn,
            { header: "Código", render: (i) => i.code },
            { header: "Tipo", render: (i) => ROOM_TYPE[i.type as keyof typeof ROOM_TYPE] },
            { header: "Capacidade", render: (i) => i.capacity },
            { header: "Filial", render: (i) => i.branch?.name },
            activeColumn,
          ]}
        />
      ),
    },
    {
      id: "escalas", label: "Escala de notas",
      content: (
        <ResourcePage<Item>
          title="Escala de notas" endpoint="grade-scales" newLabel="Novo Conceito" can={settings}
          fields={[
            name,
            { name: "letter_grade", label: "Conceito", required: true },
            { name: "min_score", label: "Nota mínima", type: "number", required: true },
            { name: "max_score", label: "Nota máxima", type: "number", required: true },
            { name: "grade_point", label: "Pontos", type: "number", required: true, default: "0" },
            description,
          ]}
          columns={[{ header: "Conceito", render: (i) => i.letter_grade }, nameColumn, { header: "Intervalo", render: (i) => `${i.min_score} a ${i.max_score}` }]}
        />
      ),
    },
    {
      id: "filiais", label: "Filiais",
      content: (
        <ResourcePage<Item>
          title="Filiais" endpoint="branches" newLabel="Nova Filial" can={isAdmin ? settings : {}}
          fields={[name, { name: "email", label: "Email", type: "email" }, { name: "phone", label: "Telefone", type: "tel" }, { name: "address", label: "Endereço", type: "textarea" }]}
          columns={[
            { header: "Nome", render: (i) => <>{i.name} {i.is_main && <Badge value="Principal" tone="blue" />}</> },
            { header: "Email", render: (i) => i.email },
            { header: "Telefone", render: (i) => i.phone },
          ]}
        />
      ),
    },
  ];
  return <Tabs tabs={tabs} />;
}
