import { useState, type FormEvent } from "react";
import { useQuery, useQueryClient } from "@tanstack/react-query";
import { ErrorBox, inputClass, Loading, Modal, primaryButton } from "@/components/resource/ui";
import { apiError, fetchList } from "@/lib/resource";
import { api } from "@/services/api";

export interface Assessment {
  id: string;
  name: string;
  type: string;
  date: string;
  max_score: number;
  weight: number;
  is_published: boolean;
  academic_period?: { name: string };
  course_offering?: { class_group_id: string; subject?: { name: string }; class_group?: { name: string } };
}

interface Row {
  student_id: string;
  name: string;
  score: string;
  comments: string;
}

/** Pauta: lançamento das notas de todos os alunos de uma avaliação. */
export function GradeSheet({ assessment, onClose }: { assessment: Assessment; onClose: () => void }) {
  const queryClient = useQueryClient();
  const [edits, setEdits] = useState<Record<string, Partial<Row>>>({});
  const [error, setError] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const sheet = useQuery({
    queryKey: ["grade-sheet", assessment.id],
    queryFn: async () => {
      const [enrollments, grades] = await Promise.all([
        fetchList<{ student_id: string; student: { name: string } }>("enrollments", {
          class_group_id: assessment.course_offering?.class_group_id, status: "active", per_page: 200,
        }),
        fetchList<{ student_id: string; score: number; comments?: string }>("grades", { assessment_id: assessment.id }),
      ]);
      const known = new Map(grades.data.map((grade) => [grade.student_id, grade]));
      return enrollments.data.map((enrollment): Row => ({
        student_id: enrollment.student_id,
        name: enrollment.student.name,
        score: known.get(enrollment.student_id)?.score.toString() ?? "",
        comments: known.get(enrollment.student_id)?.comments ?? "",
      }));
    },
  });
  const rows = (sheet.data ?? []).map((row) => ({ ...row, ...edits[row.student_id] }));
  const edit = (id: string, change: Partial<Row>) => setEdits((prev) => ({ ...prev, [id]: { ...prev[id], ...change } }));

  const save = async (event: FormEvent) => {
    event.preventDefault();
    const grades = rows.filter((row) => row.score !== "").map(({ student_id, score, comments }) => ({ student_id, score: Number(score), comments }));
    if (grades.length === 0) return setError("Preencha pelo menos uma nota.");
    setSaving(true);
    setError(null);
    try {
      await api.post("/v1/grades/bulk", { assessment_id: assessment.id, grades });
      await queryClient.invalidateQueries();
      onClose();
    } catch (err) {
      setError(apiError(err));
      setSaving(false);
    }
  };

  return (
    <Modal title={`Notas: ${assessment.name} (máx. ${assessment.max_score})`} onClose={onClose}>
      <form onSubmit={save} className="space-y-3">
        <ErrorBox message={error ?? (sheet.error ? apiError(sheet.error) : null)} />
        {sheet.isLoading && <Loading />}
        {rows.map((row) => (
          <div key={row.student_id} className="grid grid-cols-[1fr_6rem_1fr] gap-3 items-center">
            <span className="text-sm">{row.name}</span>
            <input type="number" step="any" min={0} max={assessment.max_score} aria-label={`Nota de ${row.name}`} value={row.score} onChange={(e) => edit(row.student_id, { score: e.target.value })} className={inputClass} />
            <input placeholder="Observação" aria-label={`Observação de ${row.name}`} value={row.comments} onChange={(e) => edit(row.student_id, { comments: e.target.value })} className={inputClass} />
          </div>
        ))}
        {sheet.data?.length === 0 && <p className="text-gray-500">A turma não tem alunos matriculados.</p>}
        <div className="flex justify-end pt-4 border-t border-gray-200">
          <button type="submit" disabled={saving || rows.length === 0} className={primaryButton}>{saving ? "Salvando..." : "Salvar notas"}</button>
        </div>
      </form>
    </Modal>
  );
}
