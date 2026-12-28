import { useState } from "react";
import { ResourcePage } from "@/components/resource/ResourcePage";
import { Tabs } from "@/components/resource/Tabs";
import { Badge } from "@/components/resource/ui";
import { formatDate, today } from "@/lib/format";
import { ASSESSMENT_TYPE, options } from "@/lib/labels";
import { sources } from "@/lib/sources";
import { GradeSheet, type Assessment } from "./GradeSheet";

interface Grade {
  id: string;
  score: number;
  comments?: string;
  student?: { name: string };
  subject?: { name: string };
  assessment?: { name: string; max_score: number };
}

const typeName = (type: string) => ASSESSMENT_TYPE[type as keyof typeof ASSESSMENT_TYPE] ?? type;

export function AssessmentsPage() {
  const [grading, setGrading] = useState<Assessment | null>(null);
  const publish = (published: boolean) => ({
    permission: "assessments.edit", method: "put" as const,
    visible: (a: Assessment) => a.is_published !== published,
    url: (a: Assessment) => `assessments/${a.id}`,
    body: () => ({ is_published: published }),
  });
  return (
    <>
      <Tabs
        tabs={[
          {
            id: "avaliacoes", label: "Avaliações",
            content: (
              <ResourcePage<Assessment>
                title="Avaliações" subtitle="Alunos e encarregados só veem avaliações publicadas"
                endpoint="assessments" newLabel="Nova Avaliação" searchable
                can={{ create: "assessments.create", edit: "assessments.edit", delete: "assessments.delete" }}
                filters={[
                  { name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups },
                  { name: "type", label: "Tipo", type: "select", options: options(ASSESSMENT_TYPE) },
                ]}
                fields={[
                  { name: "name", label: "Nome", required: true },
                  { name: "type", label: "Tipo", type: "select", options: options(ASSESSMENT_TYPE), required: true, default: "test" },
                  { name: "course_offering_id", label: "Disciplina e turma", type: "select", source: sources.offerings, required: true, createOnly: true },
                  { name: "academic_period_id", label: "Período", type: "select", source: sources.periods, required: true },
                  { name: "date", label: "Data", type: "date", required: true, default: today() },
                  { name: "max_score", label: "Nota máxima", type: "number", required: true, default: "20" },
                  { name: "weight", label: "Peso (%)", type: "number", required: true, default: "100" },
                  { name: "description", label: "Descrição", type: "textarea" },
                ]}
                columns={[
                  { header: "Avaliação", render: (a) => <><p className="font-medium">{a.name}</p><p className="text-gray-500">{typeName(a.type)}</p></> },
                  { header: "Disciplina", render: (a) => a.course_offering?.subject?.name },
                  { header: "Turma", render: (a) => a.course_offering?.class_group?.name },
                  { header: "Data", render: (a) => formatDate(a.date) },
                  { header: "Máx. / Peso", render: (a) => `${a.max_score} / ${a.weight}%` },
                  { header: "Estado", render: (a) => <Badge value={a.is_published ? "Publicada" : "Rascunho"} tone={a.is_published ? "green" : "gray"} /> },
                ]}
                actions={[
                  { label: "Notas", permission: "assessments.grade", run: setGrading },
                  { label: "Publicar", ...publish(true) },
                  { label: "Despublicar", ...publish(false) },
                ]}
              />
            ),
          },
          {
            id: "notas", label: "Notas",
            content: (
              <ResourcePage<Grade>
                title="Notas" endpoint="grades"
                filters={[{ name: "class_group_id", label: "Turma", type: "select", source: sources.classGroups }, { name: "subject_id", label: "Disciplina", type: "select", source: sources.subjects }]}
                columns={[
                  { header: "Aluno", render: (g) => g.student?.name },
                  { header: "Disciplina", render: (g) => g.subject?.name },
                  { header: "Avaliação", render: (g) => g.assessment?.name },
                  { header: "Nota", render: (g) => <strong>{g.score} / {g.assessment?.max_score}</strong> },
                  { header: "Observação", render: (g) => g.comments },
                ]}
              />
            ),
          },
        ]}
      />
      {grading && <GradeSheet assessment={grading} onClose={() => setGrading(null)} />}
    </>
  );
}
