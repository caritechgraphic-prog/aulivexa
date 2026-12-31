import { useQuery } from "@tanstack/react-query";
import { Card, ErrorBox, Loading, Person } from "@/components/resource/ui";
import { apiError } from "@/lib/resource";
import { api } from "@/services/api";
import { ProgressBar } from "./ProgressBar";

interface Progress {
  lessons_count: number;
  quizzes_count: number;
  students: { id: string; name: string; student_number: string; completed_count: number; quizzes_done: number; average_score: number | null }[];
}

export function ProgressTable({ courseId }: { courseId: string }) {
  const { data, error, isLoading } = useQuery({
    queryKey: ["course-progress", courseId],
    queryFn: async () => (await api.get<Progress>(`/v1/courses/${courseId}/progress`)).data,
  });
  if (isLoading) return <Loading />;
  if (!data) return <ErrorBox message={apiError(error)} />;

  return (
    <Card className="overflow-x-auto">
      <table className="min-w-full divide-y divide-slate-200 text-sm">
        <thead className="bg-gray-50 text-left text-xs font-semibold text-slate-600">
          <tr>{["Aluno", "Aulas concluídas", "Progresso", "Questionários", "Média"].map((header) => <th key={header} className="px-5 py-3">{header}</th>)}</tr>
        </thead>
        <tbody className="divide-y divide-slate-200 text-slate-700">
          {data.students.map((student) => (
            <tr key={student.id}>
              <td className="px-5 py-3"><Person name={student.name} detail={student.student_number} /></td>
              <td className="px-5 py-3 tabular-nums">{student.completed_count} de {data.lessons_count}</td>
              <td className="min-w-[10rem] px-5 py-3"><ProgressBar done={student.completed_count} total={data.lessons_count} label={`Progresso de ${student.name}`} /></td>
              <td className="px-5 py-3 tabular-nums">{student.quizzes_done} de {data.quizzes_count}</td>
              <td className="px-5 py-3 tabular-nums">{student.average_score === null ? "-" : `${student.average_score}%`}</td>
            </tr>
          ))}
          {data.students.length === 0 && <tr><td colSpan={5} className="px-6 py-12 text-center text-slate-500">Não há alunos ativos nas turmas deste curso.</td></tr>}
        </tbody>
      </table>
    </Card>
  );
}
