import { useState } from "react";
import { Link, useNavigate } from "react-router-dom";
import { keepPreviousData, useQuery } from "@tanstack/react-query";
import { ResourcePage } from "@/components/resource/ResourcePage";
import { Badge, Card, ErrorBox, Loading, PageHeader, Pagination } from "@/components/resource/ui";
import { useAuth } from "@/contexts/AuthContext";
import { options } from "@/lib/labels";
import { apiError, fetchList } from "@/lib/resource";
import { sources } from "@/lib/sources";
import { ProgressBar } from "./ProgressBar";
import type { Course } from "./types";

export function CoursesPage() {
  const { hasPermission } = useAuth();
  return hasPermission("courses.edit") ? <ManageCourses /> : <MyCourses />;
}

function ManageCourses() {
  const { hasPermission } = useAuth();
  const navigate = useNavigate();
  const publish = (published: boolean) => ({
    permission: "courses.edit", method: "put" as const,
    visible: (course: Course) => course.is_published !== published,
    url: (course: Course) => `courses/${course.id}`,
    body: () => ({ is_published: published }),
  });

  return (
    <ResourcePage<Course>
      title="Cursos online" subtitle="Crie o curso, adicione as aulas e publique. Os alunos são avisados na primeira publicação."
      endpoint="courses" newLabel="Novo Curso" searchable
      can={{ create: "courses.create", edit: "courses.edit", delete: "courses.delete" }}
      filters={[
        { name: "subject_id", label: "Disciplina", type: "select", source: sources.subjects },
        { name: "is_published", label: "Estado", type: "select", options: options({ "1": "Publicado", "0": "Rascunho" }) },
      ]}
      fields={[
        { name: "title", label: "Título", required: true, wide: true },
        { name: "description", label: "Descrição", type: "textarea" },
        { name: "subject_id", label: "Disciplina", type: "select", source: sources.subjects },
        ...(hasPermission("courses.manage") ? [{ name: "instructor_id", label: "Professor", type: "select" as const, source: sources.teachers }] : []),
        { name: "class_group_ids", label: "Turmas", type: "multiselect", source: sources.classGroups, hint: "Sem turmas escolhidas, o curso é para toda a escola." },
      ]}
      columns={[
        { header: "Curso", render: (c) => <><Link to={`/courses/${c.id}`} className="font-medium text-primary-700 hover:underline">{c.title}</Link><p className="text-slate-500">{c.subject?.name}</p></> },
        { header: "Professor", render: (c) => c.instructor?.name },
        { header: "Turmas", render: (c) => c.class_groups.map((group) => group.name).join(", ") || "Toda a escola" },
        { header: "Aulas", render: (c) => c.lessons_count },
        { header: "Estado", render: (c) => <Badge value={c.is_published ? "Publicado" : "Rascunho"} tone={c.is_published ? "green" : "gray"} /> },
      ]}
      actions={[
        { label: "Aulas e progresso", run: (c) => navigate(`/courses/${c.id}`) },
        { label: "Publicar", ...publish(true) },
        { label: "Despublicar", ...publish(false) },
      ]}
    />
  );
}

function MyCourses() {
  const [page, setPage] = useState(1);
  const { data, error, isLoading } = useQuery({
    queryKey: ["resource", "courses", { page }],
    queryFn: () => fetchList<Course>("courses", { page, per_page: 12 }),
    placeholderData: keepPreviousData,
  });

  return (
    <div className="space-y-6">
      <PageHeader title="Os meus cursos" subtitle="Aprenda ao seu ritmo. O seu progresso fica guardado." />
      <ErrorBox message={error ? apiError(error) : null} />
      {isLoading && <Loading />}
      {data?.data.length === 0 && <Card className="p-12 text-center text-slate-500">Ainda não há cursos para a sua turma.</Card>}
      <ul className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
        {data?.data.map((course) => (
          <li key={course.id}>
            <Link to={`/courses/${course.id}`} className="flex h-full flex-col rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-primary-300 hover:shadow-md">
              {course.subject && <span className="text-sm text-primary-700">{course.subject.name}</span>}
              <h2 className="text-lg font-semibold text-slate-900">{course.title}</h2>
              {course.description && <p className="mt-1 line-clamp-3 text-sm text-slate-600">{course.description}</p>}
              <p className="mb-3 mt-4 text-sm text-slate-500">
                {course.instructor?.name && `${course.instructor.name}, `}{course.completed_count} de {course.lessons_count} aulas
              </p>
              <div className="mt-auto"><ProgressBar done={course.completed_count} total={course.lessons_count} label={`Progresso em ${course.title}`} /></div>
            </Link>
          </li>
        ))}
      </ul>
      {data && <Pagination page={page} lastPage={data.last_page} total={data.total} onChange={setPage} />}
    </div>
  );
}
