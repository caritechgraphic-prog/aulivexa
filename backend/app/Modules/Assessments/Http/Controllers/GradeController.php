<?php

namespace App\Modules\Assessments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Assessments\Models\Assessment;
use App\Modules\Assessments\Models\Grade;
use App\Modules\Students\Support\StudentVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GradeController extends Controller
{
    private const RELATIONS = ["academicEnrollment.student", "assessment.courseOffering.subject:id,name", "gradedByUser:id,name"];

    public function index(Request $request): JsonResponse
    {
        $query = Grade::with(self::RELATIONS);
        $ids = StudentVisibility::ids($request->user());

        if ($ids !== null) {
            // Alunos e encarregados só veem notas de avaliações publicadas.
            $query->whereHas("academicEnrollment", fn ($q) => $q->whereIn("student_id", $ids))
                ->whereHas("assessment", fn ($q) => $q->where("is_published", true));
        }

        $query->when($request->query("assessment_id"), fn ($q, $id) => $q->where("assessment_id", $id))
            ->when($request->query("student_id"), fn ($q, $id) => $q->whereHas("academicEnrollment", fn ($e) => $e->where("student_id", $id)))
            ->when($request->query("class_group_id"), fn ($q, $id) => $q->whereHas("academicEnrollment", fn ($e) => $e->where("class_group_id", $id)))
            ->when($request->query("subject_id"), fn ($q, $id) => $q->whereHas("assessment.courseOffering", fn ($o) => $o->where("subject_id", $id)));

        return response()->json($query->latest()->limit(1000)->get()->map($this->present(...)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            "assessment_id" => "required|uuid|tenant_exists:assessments",
            ...$this->gradeRules(),
        ]);
        $grade = $this->record(Assessment::with("courseOffering")->findOrFail($data["assessment_id"]), $data, $request->user());

        return response()->json($this->present($grade->load(self::RELATIONS)), 201);
    }

    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            "assessment_id" => "required|uuid|tenant_exists:assessments",
            "grades" => "required|array|min:1|max:500",
            ...collect($this->gradeRules())->mapWithKeys(fn ($rule, $field) => ["grades.*.{$field}" => $rule])->all(),
        ]);
        $assessment = Assessment::with("courseOffering")->findOrFail($data["assessment_id"]);
        $count = DB::transaction(fn () => collect($data["grades"])
            ->each(fn ($grade) => $this->record($assessment, $grade, $request->user()))
            ->count());

        return response()->json(["message" => "Notas gravadas com sucesso", "count" => $count]);
    }

    private function gradeRules(): array
    {
        return [
            "student_id" => "required|uuid|tenant_exists:students",
            "score" => "required|numeric|min:0",
            "comments" => "nullable|string|max:1000",
            "is_final" => "sometimes|boolean",
        ];
    }

    private function record(Assessment $assessment, array $data, User $user): Grade
    {
        if ($data["score"] > $assessment->max_score) {
            throw ValidationException::withMessages([
                "score" => "A nota não pode ser superior a {$assessment->max_score}.",
            ]);
        }

        $enrollment = AcademicEnrollment::where("student_id", $data["student_id"])
            ->where("class_group_id", $assessment->courseOffering->class_group_id)
            ->first();

        if (!$enrollment) {
            throw ValidationException::withMessages([
                "student_id" => "O aluno não está matriculado na turma desta avaliação.",
            ]);
        }

        return Grade::updateOrCreate(
            ["academic_enrollment_id" => $enrollment->id, "assessment_id" => $assessment->id],
            [
                "academic_period_id" => $assessment->academic_period_id,
                "score" => $data["score"],
                "feedback" => $data["comments"] ?? null,
                "is_final" => $data["is_final"] ?? false,
                "status" => "published",
                "graded_by" => $user->id,
                "graded_at" => now(),
            ]
        );
    }

    private function present(Grade $grade): array
    {
        $student = $grade->academicEnrollment?->student;

        return [
            ...$grade->only(["id", "assessment_id", "score", "graded_by", "graded_at", "is_final", "tenant_id", "created_at", "updated_at"]),
            "student_id" => $student?->id,
            "student" => $student?->only(["id", "name"]),
            "comments" => $grade->feedback,
            "assessment" => $grade->assessment?->only(["id", "name", "type", "max_score", "weight"]),
            "subject" => $grade->assessment?->courseOffering?->subject?->only(["id", "name"]),
            "graded_by_name" => $grade->gradedByUser?->name,
        ];
    }
}
