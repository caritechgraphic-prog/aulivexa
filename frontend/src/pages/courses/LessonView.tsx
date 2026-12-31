import { useState } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { Card, ErrorBox, primaryButton, secondaryButton } from "@/components/resource/ui";
import { apiError } from "@/lib/resource";
import { videoEmbed } from "@/lib/video";
import { api } from "@/services/api";
import { QuizView } from "./QuizView";
import type { Lesson } from "./types";

interface Props {
  courseId: string;
  lesson: Lesson;
  preview: boolean;
  onNext?: () => void;
}

export function LessonView({ courseId, lesson, preview, onNext }: Props) {
  const queryClient = useQueryClient();
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const url = `/v1/courses/${courseId}/lessons/${lesson.id}`;
  const embed = lesson.video_url ? videoEmbed(lesson.video_url) : null;

  const complete = async () => {
    setSaving(true);
    setError(null);
    try {
      await api.post(`${url}/complete`);
      await queryClient.invalidateQueries();
      onNext?.();
    } catch (err) {
      setError(apiError(err));
    } finally {
      setSaving(false);
    }
  };

  return (
    <Card className="space-y-6 p-5 sm:p-8">
      <header>
        <h2 className="text-xl font-semibold text-slate-900">{lesson.title}</h2>
        {lesson.duration_minutes && <p className="mt-1 text-sm text-slate-500">{lesson.duration_minutes} min</p>}
      </header>
      {embed && (
        <iframe src={embed} title={`Vídeo: ${lesson.title}`} allow="encrypted-media; picture-in-picture; fullscreen" allowFullScreen referrerPolicy="strict-origin-when-cross-origin" className="aspect-video w-full rounded-lg bg-slate-900" />
      )}
      {lesson.video_url && !embed && (
        <a href={lesson.video_url} target="_blank" rel="noreferrer" className={secondaryButton}><i className="fas fa-play mr-2" />Ver vídeo</a>
      )}
      {lesson.content && <p className="max-w-prose whitespace-pre-line break-words leading-relaxed text-slate-700">{lesson.content}</p>}
      {lesson.material_url && (
        <a href={lesson.material_url} target="_blank" rel="noreferrer" className={secondaryButton}><i className="fas fa-paperclip mr-2" />Abrir material de apoio</a>
      )}
      {lesson.type === "quiz" && <QuizView url={url} lesson={lesson} preview={preview} />}
      <ErrorBox message={error} />
      <footer className="flex flex-wrap items-center gap-4 border-t border-slate-200 pt-5 empty:hidden">
        {lesson.type === "lesson" && !preview && !lesson.completed && (
          <button type="button" onClick={complete} disabled={saving} className={primaryButton}>{saving ? "A guardar..." : "Marcar como concluída"}</button>
        )}
        {lesson.completed && <span className="text-sm font-medium text-green-700"><i className="fas fa-check-circle mr-2" />Concluída</span>}
        {onNext && <button type="button" onClick={onNext} className={`${secondaryButton} ml-auto`}>Aula seguinte<i className="fas fa-arrow-right ml-2" /></button>}
      </footer>
    </Card>
  );
}
