<?php

namespace App\Modules\Courses\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Communication\Services\Notifier;
use App\Modules\Courses\Models\Course;
use App\Modules\Courses\Models\Lesson;
use App\Modules\Courses\Models\LessonCompletion;
use App\Modules\Courses\Models\QuizAttempt;
use App\Modules\Courses\Support\CourseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CourseController extends Controller
{
    private const WITH = ["instructor:id,name", "subject:id,name", "classGroups:id,name"];

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        $user = $request->user();

        $courses = CourseAccess::visible($user)->with(self::WITH)
            ->withCount(["lessons", "completions as completed_count" => fn ($q) => $q
                ->where("user_id", $user->id)->whereHas("lesson")])
            ->when($request->query("search"), fn ($q, $term) => $q
                ->whereRaw("lower(title) like ?", ["%" . Str::lower($term) . "%"]))
            ->when($request->query("subject_id"), fn ($q, $id) => $q->where("subject_id", $id))
            ->when($request->has("is_published"), fn ($q) => $q->where("is_published", $request->boolean("is_published")))
            ->orderByDesc("created_at")->orderBy("id")
            ->paginate((int) $request->query("per_page", 15));

        return response()->json($courses->through(fn (Course $course) => $this->present($course)));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $user = $request->user();
        $staff = CourseAccess::isStaff($user);
        $course = CourseAccess::visible($user)->with([...self::WITH, "lessons"])->findOrFail($id);
        $done = LessonCompletion::where("course_id", $id)->where("user_id", $user->id)->pluck("lesson_id")->flip();
        $attempts = QuizAttempt::where("course_id", $id)->where("user_id", $user->id)->get()->groupBy("lesson_id");

        $lessons = $course->lessons->map(function (Lesson $lesson) use ($staff, $done, $attempts) {
            $mine = $attempts->get($lesson->id, collect());
            $data = [
                ...$lesson->toArray(),
                "completed" => $done->has($lesson->id),
                "attempts_used" => $mine->count(),
                "best_score" => $mine->max("score"),
            ];

            // As respostas certas nunca são enviadas aos alunos.
            if (!$staff && $lesson->questions) {
                $data["questions"] = array_map(fn ($q) => ["text" => $q["text"], "options" => $q["options"]], $lesson->questions);
            }

            return $data;
        });

        return response()->json([
            ...$this->present($course->unsetRelation("lessons")),
            "lessons" => $lessons,
            "lessons_count" => $lessons->count(),
            "completed_count" => $lessons->where("completed", true)->count(),
            "can_edit" => $staff,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        return response()->json($this->save($request, new Course), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        return response()->json($this->save($request, CourseAccess::visible($request->user())->findOrFail($id)));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        CourseAccess::visible($request->user())->findOrFail($id)->delete();

        return response()->json(["message" => "Curso removido com sucesso"]);
    }

    /** Progresso e resultados de cada aluno a quem o curso se destina. */
    public function progress(Request $request, string $id): JsonResponse
    {
        $course = CourseAccess::visible($request->user())->findOrFail($id);
        $total = $course->lessons()->count();
        $quizzes = $course->lessons()->where("type", "quiz")->count();
        $students = CourseAccess::audience($course)->get()->sortBy("name")->values();
        $done = $course->completions()->whereHas("lesson")->selectRaw("user_id, count(*) as total")->groupBy("user_id")->pluck("total", "user_id");
        $best = QuizAttempt::where("course_id", $id)->whereHas("lesson")
            ->selectRaw("user_id, lesson_id, max(score) as best")->groupBy("user_id", "lesson_id")->get()->groupBy("user_id");

        return response()->json([
            "lessons_count" => $total,
            "quizzes_count" => $quizzes,
            "students" => $students->map(fn ($student) => [
                "id" => $student->id,
                "name" => $student->name,
                "student_number" => $student->student_number,
                "completed_count" => (int) ($done[$student->user_id] ?? 0),
                "quizzes_done" => $best->get($student->user_id, collect())->count(),
                // Média dos questionários já respondidos.
                "average_score" => $best->has($student->user_id) ? (int) round($best[$student->user_id]->avg("best")) : null,
            ]),
        ]);
    }

    private function save(Request $request, Course $course): array
    {
        $required = $course->exists ? "sometimes|required" : "required";
        $data = $request->validate([
            "title" => "{$required}|string|max:255",
            "description" => "nullable|string|max:5000",
            "subject_id" => "nullable|uuid|tenant_exists:subjects",
            "instructor_id" => "nullable|uuid|tenant_exists:users",
            "class_group_ids" => "sometimes|array|max:200",
            "class_group_ids.*" => "uuid|distinct|tenant_exists:class_groups",
            "is_published" => "sometimes|boolean",
        ]);
        $user = $request->user();

        // Só a gestão pode entregar o curso a outro professor.
        if (!$user->can("courses.manage")) {
            unset($data["instructor_id"]);
        }
        if (!$course->exists) {
            $data["instructor_id"] ??= $user->id;
        }

        $publishing = ($data["is_published"] ?? false) && !$course->is_published;
        if ($publishing && (!$course->exists || !$course->lessons()->exists())) {
            throw ValidationException::withMessages(["is_published" => "Adicione pelo menos uma aula antes de publicar o curso."]);
        }

        $first = $publishing && !$course->published_at;
        if ($first) {
            $data["published_at"] = now();
        }

        DB::transaction(function () use ($course, $data, $first) {
            $course->fill(collect($data)->except("class_group_ids")->all())->save();

            if (array_key_exists("class_group_ids", $data)) {
                $course->classGroups()->sync($data["class_group_ids"]);
            }

            // Avisa uma única vez, mesmo que o curso seja despublicado e volte a ser publicado.
            if ($first) {
                Notifier::send(
                    CourseAccess::audience($course)->pluck("user_id"), $course->tenant_id, "course",
                    "Novo curso disponível", "Já pode começar o curso \"{$course->title}\".", "/courses/{$course->id}"
                );
            }
        });

        return $this->present($course->refresh()->load(self::WITH)->loadCount("lessons"));
    }

    private function present(Course $course): array
    {
        return [...$course->toArray(), "class_group_ids" => $course->classGroups->pluck("id")->all()];
    }
}
