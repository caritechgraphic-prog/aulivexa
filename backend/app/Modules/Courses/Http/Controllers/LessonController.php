<?php

namespace App\Modules\Courses\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Lesson;
use App\Modules\Courses\Models\LessonCompletion;
use App\Modules\Courses\Models\QuizAttempt;
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LessonController extends Controller
{
    public function store(Request $request, string $courseId): JsonResponse
    {
        $course = $this->course($request, $courseId);
        $data = $this->validated($request, null);
        $data["position"] = (int) $course->lessons()->max("position") + 1;

        return response()->json($course->lessons()->create([...$data, "tenant_id" => $course->tenant_id]), 201);
    }

    public function update(Request $request, string $courseId, string $id): JsonResponse
    {
        $lesson = $this->course($request, $courseId)->lessons()->findOrFail($id);
        $lesson->update($this->validated($request, $lesson));

        return response()->json($lesson);
    }

    public function destroy(Request $request, string $courseId, string $id): JsonResponse
    {
        $course = $this->course($request, $courseId);
        $lesson = $course->lessons()->findOrFail($id);

        if ($course->is_published && $course->lessons()->count() === 1) {
            throw ValidationException::withMessages(["id" => "Um curso publicado precisa de pelo menos uma aula. Despublique-o primeiro."]);
        }

        $lesson->delete();

        return response()->json(["message" => "Aula removida com sucesso"]);
    }

    public function reorder(Request $request, string $courseId): JsonResponse
    {
        $course = $this->course($request, $courseId);
        $ids = $request->validate(["ids" => "required|array", "ids.*" => "uuid|distinct"])["ids"];

        if ($course->lessons()->pluck("id")->sort()->values()->all() !== collect($ids)->sort()->values()->all()) {
            throw ValidationException::withMessages(["ids" => "A lista de aulas mudou. Atualize a página e tente de novo."]);
        }

        DB::transaction(function () use ($course, $ids) {
            foreach ($ids as $index => $id) {
                Lesson::where("course_id", $course->id)->whereKey($id)->update(["position" => $index + 1]);
            }
        });

        return response()->json(["message" => "Ordem atualizada"]);
    }

    public function complete(Request $request, string $courseId, string $id): JsonResponse
    {
        $lesson = $this->learnerLesson($request, $courseId, $id);

        if ($lesson->isQuiz()) {
            throw ValidationException::withMessages(["id" => "O questionário fica concluído quando atingir a nota mínima."]);
        }

        $this->markCompleted($lesson, $request->user()->id);

        return response()->json(["completed" => true]);
    }

    public function attempt(Request $request, string $courseId, string $id): JsonResponse
    {
        $lesson = $this->learnerLesson($request, $courseId, $id);

        if (!$lesson->isQuiz()) {
            throw ValidationException::withMessages(["id" => "Esta aula não tem questionário."]);
        }

        $questions = $lesson->questions;
        $answers = $request->validate([
            "answers" => "required|array|list|size:" . count($questions),
            "answers.*" => "required|integer|min:0",
        ], [
            "answers.*" => "Responda a todas as perguntas.",
        ])["answers"];

        $userId = $request->user()->id;
        $results = array_map(fn ($question, $answer) => $question["correct"] === (int) $answer, $questions, $answers);
        $score = (int) floor(count(array_filter($results)) * 100 / count($questions));

        $attempt = DB::transaction(function () use ($lesson, $userId, $answers, $score) {
            // O bloqueio impede que dois envios simultâneos ultrapassem o limite.
            Lesson::whereKey($lesson->id)->lockForUpdate()->first();
            $used = QuizAttempt::where("lesson_id", $lesson->id)->where("user_id", $userId)->count();

            if ($lesson->max_attempts && $used >= $lesson->max_attempts) {
                throw ValidationException::withMessages(["answers" => "Já usou todas as tentativas deste questionário."]);
            }

            $attempt = QuizAttempt::create([
                "tenant_id" => $lesson->tenant_id, "course_id" => $lesson->course_id, "lesson_id" => $lesson->id,
                "user_id" => $userId, "answers" => $answers, "score" => $score, "passed" => $score >= $lesson->pass_score,
            ]);

            if ($attempt->passed) {
                $this->markCompleted($lesson, $userId);
            }

            return $attempt;
        });

        return response()->json(["score" => $score, "passed" => $attempt->passed, "results" => $results], 201);
    }

    private function course(Request $request, string $id): Course
    {
        return CourseAccess::visible($request->user())->findOrFail($id);
    }

    /** O progresso é só dos alunos: quem gere o curso pré-visualiza sem registar. */
    private function learnerLesson(Request $request, string $courseId, string $id): Lesson
    {
        abort_if(CourseAccess::isStaff($request->user()), 403, "Só os alunos registam progresso.");

        return $this->course($request, $courseId)->lessons()->findOrFail($id);
    }

    private function markCompleted(Lesson $lesson, string $userId): void
    {
        LessonCompletion::firstOrCreate(
            ["lesson_id" => $lesson->id, "user_id" => $userId],
            ["tenant_id" => $lesson->tenant_id, "course_id" => $lesson->course_id]
        );
    }

    private function validated(Request $request, ?Lesson $lesson): array
    {
        $type = $lesson?->type ?? $request->input("type");
        $data = $request->validate([
            "type" => $lesson ? "prohibited" : "required|in:lesson,quiz",
            "title" => "required|string|max:255",
            "topic" => "nullable|string|max:255",
            "content" => "nullable|string|max:100000",
            "video_url" => "nullable|url:http,https|max:500",
            "material_url" => "nullable|url:http,https|max:500",
            "duration_minutes" => "nullable|integer|min:1|max:1000",
            ...($type === "quiz" ? [
                "questions" => "required|array|list|min:1|max:100",
                "questions.*.text" => "required|string|max:1000",
                "questions.*.options" => "required|array|list|min:2|max:8",
                "questions.*.options.*" => "required|string|max:500",
                "questions.*.correct" => "required|integer|min:0",
                "pass_score" => "required|integer|min:1|max:100",
                "max_attempts" => "nullable|integer|min:1|max:100",
            ] : []),
        ]);

        if ($type === "quiz") {
            $data["questions"] = array_map(fn ($q) => [
                "text" => $q["text"], "options" => $q["options"], "correct" => (int) $q["correct"],
            ], $data["questions"]);

            foreach ($data["questions"] as $question) {
                if ($question["correct"] >= count($question["options"])) {
                    throw ValidationException::withMessages(["questions" => "Indique a resposta certa de cada pergunta."]);
                }
            }
        }

        return $data;
    }
}
