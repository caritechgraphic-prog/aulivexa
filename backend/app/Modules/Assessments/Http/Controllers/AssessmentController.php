<?php

namespace App\Modules\Assessments\Http\Controllers;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\CourseOffering;
use App\Modules\Assessments\Models\Assessment;
use App\Modules\Assessments\Models\Grade;
use App\Modules\Assessments\Models\GradeScale;
use App\Modules\Core\Http\Controllers\CrudController;
use App\Modules\Students\Support\StudentVisibility;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssessmentController extends CrudController
{
    protected function definitions(): array
    {
        return [
            "assessments" => [
                "model" => Assessment::class,
                "usedBy" => [[Grade::class, "assessment_id", "notas"]],
                "with" => ["courseOffering.subject:id,name,code", "courseOffering.classGroup:id,name", "academicPeriod:id,name"],
                "search" => ["name"],
                "filters" => ["course_offering_id", "academic_period_id", "type", "is_published"],
                "order" => ["date", "desc"],
                "scope" => function (Builder $query, Request $request) {
                    $ids = StudentVisibility::ids($request->user());

                    if ($ids !== null) {
                        $query->where("is_published", true)->whereHas(
                            "courseOffering.classGroup.students",
                            fn ($q) => $q->whereIn("student_id", $ids)
                        );
                    }

                    foreach (["subject_id", "class_group_id", "teacher_id"] as $column) {
                        $query->when($request->query($column), fn ($q, $value) => $q->whereHas(
                            "courseOffering",
                            fn ($offering) => $offering->where($column, $value)
                        ));
                    }
                },
                "rules" => fn ($model) => [
                    "course_offering_id" => "required|uuid|tenant_exists:course_offerings",
                    "academic_period_id" => "required|uuid|tenant_exists:academic_periods",
                    "name" => "required|string|max:255",
                    "type" => "required|in:test,exam,assignment,project,presentation,oral,practical,participation,other",
                    "description" => "nullable|string",
                    "max_score" => "required|numeric|min:0.01|max:999",
                    "weight" => "required|numeric|min:0|max:100",
                    "date" => "required|date",
                    "start_time" => "nullable|date_format:H:i",
                    "end_time" => "nullable|date_format:H:i",
                    "location" => "nullable|string|max:255",
                    "is_published" => "sometimes|boolean",
                ],
                "prepare" => fn (array $data, $model) => $this->prepareAssessment($data, $model),
            ],
            "grade-scales" => [
                "model" => GradeScale::class,
                "paginate" => false,
                "order" => ["min_score", "desc"],
                "rules" => fn ($model) => [
                    "name" => "required|string|max:100",
                    "description" => "nullable|string",
                    "min_score" => "required|numeric|min:0|max:999",
                    "max_score" => "required|numeric|gte:min_score|max:999",
                    "letter_grade" => "required|string|max:10",
                    "grade_point" => "required|numeric|min:0|max:999",
                    "color" => "nullable|string|max:20",
                    "is_default" => "sometimes|boolean",
                ],
            ],
        ];
    }

    private function prepareAssessment(array $data, ?Assessment $model): array
    {
        $offering = CourseOffering::findOrFail($data["course_offering_id"] ?? $model->course_offering_id);
        $period = AcademicPeriod::findOrFail($data["academic_period_id"] ?? $model->academic_period_id);

        if ($period->academic_year_id !== $offering->academic_year_id) {
            throw ValidationException::withMessages([
                "academic_period_id" => "O período não pertence ao ano letivo da turma.",
            ]);
        }

        $highest = $model?->grades()->max("score");

        if ($highest !== null && isset($data["max_score"]) && $data["max_score"] < $highest) {
            throw ValidationException::withMessages([
                "max_score" => "Já existem notas superiores a este valor.",
            ]);
        }

        $data["academic_year_id"] = $offering->academic_year_id;

        if (array_key_exists("is_published", $data)) {
            $data["published_at"] = $data["is_published"] ? ($model?->published_at ?? now()) : null;
        }

        return $data;
    }
}
