import { useState, type FormEvent, type ReactNode } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { ErrorBox, inputClass, Modal, primaryButton, secondaryButton } from "@/components/resource/ui";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";
import type { Lesson, Question } from "./types";

interface Props {
  courseId: string;
  type: Lesson["type"];
  lesson?: Lesson;
  topics: string[];
  onClose: () => void;
}

const emptyQuestion = (): Question => ({ text: "", options: ["", ""], correct: 0 });
const linkButton = "text-sm font-medium text-primary-600 hover:text-primary-800";

function Labelled({ id, label, hint, children }: { id: string; label: string; hint?: string; children: ReactNode }) {
  return (
    <div>
      <label htmlFor={id} className="mb-1 block text-sm font-medium text-slate-700">{label}</label>
      {children}
      {hint && <p className="mt-1 text-xs text-slate-500">{hint}</p>}
    </div>
  );
}

export function LessonForm({ courseId, type, lesson, topics, onClose }: Props) {
  const queryClient = useQueryClient();
  const quiz = type === "quiz";
  const [questions, setQuestions] = useState<Question[]>(lesson?.questions ?? [emptyQuestion()]);
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const change = (index: number, update: Partial<Question>) =>
    setQuestions((prev) => prev.map((question, i) => (i === index ? { ...question, ...update } : question)));

  const removeOption = (index: number, choice: number) => {
    const { options, correct = 0 } = questions[index];
    // A resposta certa acompanha a opção, não a posição.
    change(index, { options: options.filter((_, i) => i !== choice), correct: choice === correct ? 0 : choice < correct ? correct - 1 : correct });
  };

  const submit = async (event: FormEvent<HTMLFormElement>) => {
    event.preventDefault();
    const form = Object.fromEntries([...new FormData(event.currentTarget)].map(([key, value]) => [key, String(value).trim() || null]));
    setSaving(true);
    setError(null);
    try {
      const data = { ...form, ...(quiz && { questions }), ...(!lesson && { type }) };
      const url = `/v1/courses/${courseId}/lessons`;
      await (lesson ? api.put(`${url}/${lesson.id}`, data) : api.post(url, data));
      await queryClient.invalidateQueries();
      onClose();
    } catch (err) {
      setError(apiError(err));
      setSaving(false);
    }
  };

  return (
    <Modal title={`${lesson ? "Editar" : quiz ? "Novo" : "Nova"} ${quiz ? "questionário" : "aula"}`} onClose={onClose}>
      <form onSubmit={submit} className="space-y-4">
        <Labelled id="title" label="Título *"><input id="title" name="title" required maxLength={255} defaultValue={lesson?.title} className={inputClass} /></Labelled>
        <Labelled id="topic" label="Tópico" hint="Agrupa aulas seguidas, por exemplo: Capítulo 1">
          <input id="topic" name="topic" maxLength={255} list="topics" defaultValue={lesson?.topic ?? ""} className={inputClass} />
          <datalist id="topics">{topics.map((topic) => <option key={topic} value={topic} />)}</datalist>
        </Labelled>
        <Labelled id="content" label={quiz ? "Instruções" : "Texto da aula"}>
          <textarea id="content" name="content" rows={quiz ? 3 : 8} defaultValue={lesson?.content ?? ""} className={inputClass} />
        </Labelled>
        <div className="grid gap-4 md:grid-cols-2">
          {quiz ? (
            <>
              <Labelled id="pass_score" label="Nota mínima (%) *"><input id="pass_score" name="pass_score" type="number" min={1} max={100} required defaultValue={lesson?.pass_score ?? 50} className={inputClass} /></Labelled>
              <Labelled id="max_attempts" label="Máximo de tentativas" hint="Vazio: sem limite"><input id="max_attempts" name="max_attempts" type="number" min={1} max={100} defaultValue={lesson?.max_attempts ?? ""} className={inputClass} /></Labelled>
            </>
          ) : (
            <>
              <Labelled id="video_url" label="Ligação do vídeo" hint="YouTube e Vimeo abrem na própria aula"><input id="video_url" name="video_url" type="url" placeholder="https://" defaultValue={lesson?.video_url ?? ""} className={inputClass} /></Labelled>
              <Labelled id="material_url" label="Ligação do material" hint="Por exemplo, um PDF no Google Drive"><input id="material_url" name="material_url" type="url" placeholder="https://" defaultValue={lesson?.material_url ?? ""} className={inputClass} /></Labelled>
            </>
          )}
          <Labelled id="duration_minutes" label="Duração (minutos)"><input id="duration_minutes" name="duration_minutes" type="number" min={1} max={1000} defaultValue={lesson?.duration_minutes ?? ""} className={inputClass} /></Labelled>
        </div>

        {quiz && questions.map((question, index) => (
          <fieldset key={index} className="space-y-3 rounded-lg border border-slate-200 p-4">
            <legend className="px-1 text-sm font-semibold text-slate-900">Pergunta {index + 1}</legend>
            <input aria-label={`Texto da pergunta ${index + 1}`} required maxLength={1000} placeholder="Escreva a pergunta" value={question.text} onChange={(e) => change(index, { text: e.target.value })} className={inputClass} />
            <p className="text-xs text-slate-500">Marque a resposta certa.</p>
            {question.options.map((option, choice) => (
              <div key={choice} className="flex items-center gap-3">
                <input type="radio" name={`correct-${index}`} form="" aria-label={`Opção ${choice + 1} é a certa`} checked={question.correct === choice} onChange={() => change(index, { correct: choice })} />
                <input aria-label={`Opção ${choice + 1} da pergunta ${index + 1}`} required maxLength={500} placeholder={`Opção ${choice + 1}`} value={option} onChange={(e) => change(index, { options: question.options.map((text, i) => (i === choice ? e.target.value : text)) })} className={inputClass} />
                {question.options.length > 2 && <button type="button" aria-label={`Remover opção ${choice + 1}`} onClick={() => removeOption(index, choice)} className="text-slate-400 hover:text-red-600"><i className="fas fa-times" /></button>}
              </div>
            ))}
            <div className="flex justify-between">
              {question.options.length < 8 ? <button type="button" className={linkButton} onClick={() => change(index, { options: [...question.options, ""] })}>Adicionar opção</button> : <span />}
              {questions.length > 1 && <button type="button" className="text-sm font-medium text-red-600 hover:text-red-800" onClick={() => setQuestions((prev) => prev.filter((_, i) => i !== index))}>Remover pergunta</button>}
            </div>
          </fieldset>
        ))}
        {quiz && <button type="button" className={secondaryButton} onClick={() => setQuestions((prev) => [...prev, emptyQuestion()])}><i className="fas fa-plus mr-2" />Adicionar pergunta</button>}

        <ErrorBox message={error} />
        <div className="flex justify-end gap-3 border-t border-slate-200 pt-4">
          <button type="button" onClick={onClose} className={secondaryButton}>Cancelar</button>
          <button type="submit" disabled={saving} className={primaryButton}>{saving ? "A guardar..." : "Guardar"}</button>
        </div>
      </form>
    </Modal>
  );
}
