import { useState, type FormEvent } from "react";
import { useQueryClient } from "@tanstack/react-query";
import { ErrorBox, primaryButton, secondaryButton } from "@/components/resource/ui";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";
import type { Lesson } from "./types";

interface Result {
  score: number;
  passed: boolean;
  results: boolean[];
}

export function QuizView({ url, lesson, preview }: { url: string; lesson: Lesson; preview: boolean }) {
  const queryClient = useQueryClient();
  const questions = lesson.questions ?? [];
  const [answers, setAnswers] = useState<Record<number, number>>({});
  const [result, setResult] = useState<Result | null>(null);
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const left = lesson.max_attempts ? Math.max(0, lesson.max_attempts - lesson.attempts_used) : null;
  const locked = preview || !!result || left === 0;

  const submit = async (event: FormEvent) => {
    event.preventDefault();
    setSaving(true);
    setError(null);
    try {
      const { data } = await api.post<Result>(`${url}/attempts`, { answers: questions.map((_, index) => answers[index]) });
      setResult(data);
      await queryClient.invalidateQueries();
    } catch (err) {
      setError(apiError(err));
    } finally {
      setSaving(false);
    }
  };

  return (
    <form onSubmit={submit} className="space-y-6">
      <p className="text-sm text-slate-600">
        Nota mínima: {lesson.pass_score}%.{" "}
        {left === null ? "Pode tentar as vezes que quiser." : `Tentativas restantes: ${left}.`}
        {lesson.best_score != null && ` Melhor resultado: ${lesson.best_score}%.`}
      </p>
      {questions.map((question, index) => (
        <fieldset key={index} disabled={locked} className="space-y-2">
          <legend className="mb-2 font-medium text-slate-900">
            {index + 1}. {question.text}
            {result && (
              <span className={`ml-2 text-sm ${result.results[index] ? "text-green-700" : "text-red-700"}`}>
                <i className={`fas ${result.results[index] ? "fa-check" : "fa-times"} mr-1`} />{result.results[index] ? "Certa" : "Errada"}
              </span>
            )}
          </legend>
          {question.options.map((option, choice) => (
            <label key={choice} className={`flex items-center gap-3 rounded-lg border px-4 py-2.5 text-sm ${(preview ? question.correct : answers[index]) === choice ? "border-primary-500 bg-primary-50" : "border-slate-200"}`}>
              <input
                type="radio" name={`question-${index}`} required
                checked={(preview ? question.correct : answers[index]) === choice}
                onChange={() => setAnswers((prev) => ({ ...prev, [index]: choice }))}
              />
              {option}
            </label>
          ))}
        </fieldset>
      ))}
      <ErrorBox message={error} />
      {result && (
        <p role="status" className={`rounded-lg p-4 text-sm ${result.passed ? "bg-green-50 text-green-800" : "bg-yellow-50 text-yellow-800"}`}>
          {result.passed ? `Passou com ${result.score}%.` : `Teve ${result.score}%. Precisa de ${lesson.pass_score}% para passar.`}
        </p>
      )}
      {preview ? (
        <p className="text-sm text-slate-500">Pré-visualização: as respostas certas estão marcadas. Os alunos não as veem.</p>
      ) : result ? (
        left !== 0 && <button type="button" className={secondaryButton} onClick={() => { setResult(null); setAnswers({}); }}>Tentar de novo</button>
      ) : (
        left !== 0 && <button type="submit" disabled={saving} className={primaryButton}>{saving ? "A enviar..." : "Enviar respostas"}</button>
      )}
    </form>
  );
}
