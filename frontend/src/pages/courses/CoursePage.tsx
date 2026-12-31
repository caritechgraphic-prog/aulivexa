import { useRef, useState } from "react";
import { Link, useParams, useSearchParams } from "react-router-dom";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { RowMenu } from "@/components/resource/RowMenu";
import { Badge, Card, ErrorBox, Loading, PageHeader, primaryButton, secondaryButton, TabBar } from "@/components/resource/ui";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";
import { LessonForm } from "./LessonForm";
import { LessonView } from "./LessonView";
import { ProgressBar } from "./ProgressBar";
import { ProgressTable } from "./ProgressTable";
import type { CourseDetail, Lesson } from "./types";

export function CoursePage() {
  const { id = "" } = useParams();
  const queryClient = useQueryClient();
  const [params, setParams] = useSearchParams();
  const [form, setForm] = useState<{ type: Lesson["type"]; lesson?: Lesson } | null>(null);
  const startId = useRef<string>();
  const [actionError, setActionError] = useState<string | null>(null);
  const { data: course, error, isLoading } = useQuery({
    queryKey: ["course", id],
    queryFn: async () => (await api.get<CourseDetail>(`/v1/courses/${id}`)).data,
  });

  if (isLoading) return <Loading />;
  if (!course) return <ErrorBox message={apiError(error)} />;

  const { lessons, can_edit: canEdit } = course;
  const tab = canEdit && params.get("tab") === "progresso" ? "progresso" : "aulas";
  // Fixa a aula inicial: concluí-la não pode trocar de aula e esconder o resultado do questionário.
  startId.current ??= (lessons.find((lesson) => !lesson.completed) ?? lessons[0])?.id;
  const byId = (lessonId?: string | null) => lessons.find((lesson) => lesson.id === lessonId);
  const current = byId(params.get("aula")) ?? byId(startId.current) ?? lessons[0];
  const position = lessons.indexOf(current);
  const next = lessons[position + 1];
  const open = (lesson: Lesson) => setParams({ aula: lesson.id });

  const run = async (request: () => Promise<unknown>) => {
    setActionError(null);
    try {
      await request();
      await queryClient.invalidateQueries();
    } catch (err) {
      setActionError(apiError(err));
    }
  };
  const move = (index: number, step: number) => {
    const ids = lessons.map((lesson) => lesson.id);
    [ids[index], ids[index + step]] = [ids[index + step], ids[index]];
    return run(() => api.put(`/v1/courses/${id}/lessons/order`, { ids }));
  };
  const remove = (lesson: Lesson) => {
    if (window.confirm(`Remover "${lesson.title}"?`)) run(() => api.delete(`/v1/courses/${id}/lessons/${lesson.id}`));
  };

  const content = (
    <div className="grid items-start gap-6 lg:grid-cols-[20rem_minmax(0,1fr)]">
      <Card className="p-3">
        {lessons.length === 0 && <p className="p-4 text-sm text-slate-500">Ainda não há aulas. Comece por adicionar a primeira.</p>}
        <ol className="space-y-1">
          {lessons.map((lesson, index) => (
            <li key={lesson.id}>
              {lesson.topic && lesson.topic !== lessons[index - 1]?.topic && <p className="px-3 pb-1 pt-3 text-sm font-semibold text-slate-900">{lesson.topic}</p>}
              <div className={`flex items-center rounded-lg ${lesson === current ? "bg-primary-50" : "hover:bg-slate-50"}`}>
                <button type="button" onClick={() => open(lesson)} aria-current={lesson === current ? "true" : undefined} className="flex min-w-0 flex-1 items-center gap-3 px-3 py-2.5 text-left text-sm text-slate-700">
                  <i aria-hidden="true" className={`fas w-4 text-center ${lesson.completed ? "fa-check-circle text-green-600" : lesson.type === "quiz" ? "fa-question-circle text-slate-400" : "fa-play-circle text-slate-400"}`} />
                  <span className="min-w-0 flex-1 break-words">{lesson.title}{lesson.completed && <span className="sr-only"> (concluída)</span>}</span>
                </button>
                {canEdit && (
                  <RowMenu
                    items={[
                      { label: "Editar", onSelect: () => setForm({ type: lesson.type, lesson }) },
                      ...(index > 0 ? [{ label: "Mover para cima", onSelect: () => move(index, -1) }] : []),
                      ...(index < lessons.length - 1 ? [{ label: "Mover para baixo", onSelect: () => move(index, 1) }] : []),
                      { label: "Remover", danger: true, onSelect: () => remove(lesson) },
                    ]}
                  />
                )}
              </div>
            </li>
          ))}
        </ol>
      </Card>
      {current && <LessonView key={current.id} courseId={id} lesson={current} preview={canEdit} onNext={next && (() => open(next))} />}
    </div>
  );

  return (
    <div className="space-y-6">
      <Link to="/courses" className="text-sm font-medium text-primary-600 hover:text-primary-800"><i className="fas fa-arrow-left mr-2" />Todos os cursos</Link>
      <PageHeader title={course.title} subtitle={course.description ?? undefined}>
        {canEdit && (
          <div className="flex shrink-0 flex-wrap items-center gap-3">
            <Badge value={course.is_published ? "Publicado" : "Rascunho"} tone={course.is_published ? "green" : "gray"} />
            <button type="button" className={secondaryButton} onClick={() => setForm({ type: "lesson" })}>Nova aula</button>
            <button type="button" className={secondaryButton} onClick={() => setForm({ type: "quiz" })}>Novo questionário</button>
            {!course.is_published && lessons.length > 0 && (
              <button type="button" className={primaryButton} onClick={() => run(() => api.put(`/v1/courses/${id}`, { is_published: true }))}>Publicar</button>
            )}
          </div>
        )}
      </PageHeader>
      <ErrorBox message={actionError} />
      {canEdit ? (
        <TabBar
          tabs={[{ id: "aulas", label: "Aulas", content: null }, { id: "progresso", label: "Progresso dos alunos", content: null }]}
          active={tab} onChange={(value) => setParams({ tab: value })}
        />
      ) : (
        <div className="max-w-md">
          <ProgressBar done={course.completed_count} total={course.lessons_count} label="Progresso no curso" />
          {course.lessons_count > 0 && course.completed_count === course.lessons_count && <p className="mt-2 text-sm font-medium text-green-700">Curso concluído. Parabéns!</p>}
        </div>
      )}
      {tab === "progresso" ? <ProgressTable courseId={id} /> : content}
      {form && (
        <LessonForm
          courseId={id} type={form.type} lesson={form.lesson} onClose={() => setForm(null)}
          topics={[...new Set(lessons.map((lesson) => lesson.topic).filter((topic): topic is string => !!topic))]}
        />
      )}
    </div>
  );
}
