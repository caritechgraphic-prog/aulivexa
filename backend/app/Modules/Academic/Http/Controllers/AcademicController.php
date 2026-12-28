<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Models\User;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\AcademicProgram;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\CourseOffering;
use App\Modules\Academic\Models\EducationLevel;
use App\Modules\Academic\Models\Subject;
use App\Modules\Assessments\Models\Assessment;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Core\Http\Controllers\CrudController;
use App\Modules\Core\Models\AcademicYear;
use App\Modules\Core\Models\Branch;
use App\Modules\Finance\Models\Fee;
use App\Modules\Subscriptions\Services\PlanLimits;
use App\Modules\Timetables\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * Estrutura académica da instituição: filiais, anos letivos, níveis,
 * programas, disciplinas, salas, turmas, períodos e ofertas de disciplina.
 */
class AcademicController extends CrudController
{
    protected function definitions(): array
    {
        return [
            "branches" => [
                "model" => Branch::class,
                "usedBy" => [[User::class, "branch_id", "utilizadores"], [ClassGroup::class, "branch_id", "turmas"], [Classroom::class, "branch_id", "salas"]],
                "paginate" => false,
                "search" => ["name"],
                "filters" => ["status"],
                "rules" => fn ($model) => [
                    "name" => "required|string|max:255",
                    "slug" => "nullable|string|max:100|tenant_unique:branches,slug," . $model?->id,
                    "email" => "nullable|email",
                    "phone" => "nullable|string|max:20",
                    "address" => "nullable|string",
                    "status" => "sometimes|in:active,inactive",
                ],
                "prepare" => function (array $data, ?Branch $model) {
                    if (!$model) {
                        PlanLimits::ensure("max_branches", Branch::count(), "filiais");
                    }

                    return $data;
                },
            ],
            "academic-years" => [
                "model" => AcademicYear::class,
                "usedBy" => [[ClassGroup::class, "academic_year_id", "turmas"], [AcademicPeriod::class, "academic_year_id", "períodos"], [Fee::class, "academic_year_id", "taxas"]],
                "paginate" => false,
                "order" => ["start_date", "desc"],
                "filters" => ["status", "is_current"],
                "rules" => fn ($model) => [
                    "name" => "required|string|max:100",
                    "slug" => "nullable|string|max:100|tenant_unique:academic_years,slug," . $model?->id,
                    "branch_id" => "nullable|uuid|tenant_exists:branches",
                    "start_date" => "required|date",
                    "end_date" => "required|date|after:start_date",
                    "is_current" => "sometimes|boolean",
                    "status" => "sometimes|in:active,inactive,archived",
                ],
                "saved" => fn (AcademicYear $year) => $this->keepSingleCurrent($year, []),
            ],
            "education-levels" => [
                "model" => EducationLevel::class,
                "usedBy" => [[AcademicProgram::class, "education_level_id", "programas"], [Subject::class, "education_level_id", "disciplinas"], [ClassGroup::class, "education_level_id", "turmas"]],
                "paginate" => false,
                "order" => ["order", "asc"],
                "rules" => fn ($model) => [
                    "name" => "required|string|max:255",
                    "slug" => "nullable|string|max:100|tenant_unique:education_levels,slug," . $model?->id,
                    "description" => "nullable|string",
                    "order" => "sometimes|integer|min:0",
                    "is_active" => "sometimes|boolean",
                ],
            ],
            "academic-programs" => [
                "model" => AcademicProgram::class,
                "usedBy" => [[ClassGroup::class, "academic_program_id", "turmas"]],
                "paginate" => false,
                "with" => ["educationLevel:id,name"],
                "filters" => ["education_level_id", "is_active"],
                "rules" => fn ($model) => [
                    "education_level_id" => "required|uuid|tenant_exists:education_levels",
                    "name" => "required|string|max:255",
                    "slug" => "nullable|string|max:100|tenant_unique:academic_programs,slug," . $model?->id,
                    "description" => "nullable|string",
                    "duration_years" => "sometimes|integer|min:1|max:20",
                    "total_credits" => "sometimes|integer|min:0",
                    "is_active" => "sometimes|boolean",
                ],
            ],
            "subjects" => [
                "model" => Subject::class,
                "usedBy" => [[CourseOffering::class, "subject_id", "turmas"]],
                "with" => ["educationLevel:id,name"],
                "search" => ["name", "code"],
                "filters" => ["education_level_id", "is_active"],
                "rules" => fn ($model) => [
                    "education_level_id" => "nullable|uuid|tenant_exists:education_levels",
                    "name" => "required|string|max:255",
                    "code" => "required|string|max:20|tenant_unique:subjects,code," . $model?->id,
                    "slug" => "nullable|string|max:100|tenant_unique:subjects,slug," . $model?->id,
                    "description" => "nullable|string",
                    "credits" => "sometimes|integer|min:0",
                    "hours_per_week" => "sometimes|integer|min:0|max:60",
                    "is_active" => "sometimes|boolean",
                ],
            ],
            "classrooms" => [
                "model" => Classroom::class,
                "usedBy" => [[ClassGroup::class, "room_id", "turmas"], [Timetable::class, "classroom_id", "horários"]],
                "paginate" => false,
                "with" => ["branch:id,name"],
                "filters" => ["branch_id", "is_active"],
                "rules" => fn ($model) => [
                    "branch_id" => "nullable|uuid|tenant_exists:branches",
                    "name" => "required|string|max:100",
                    "code" => "required|string|max:20|tenant_unique:classrooms,code," . $model?->id,
                    "capacity" => "sometimes|integer|min:1",
                    "type" => "nullable|in:classroom,lab,auditorium,gym,library,other",
                    "building" => "nullable|string|max:100",
                    "floor" => "nullable|integer",
                    "equipment" => "nullable|array",
                    "is_active" => "sometimes|boolean",
                ],
                "prepare" => fn (array $data, $model) => $this->withDefaultBranch($data, $model),
            ],
            "class-groups" => [
                "model" => ClassGroup::class,
                "usedBy" => [[AcademicEnrollment::class, "class_group_id", "matrículas"], [CourseOffering::class, "class_group_id", "disciplinas atribuídas"]],
                "with" => ["academicYear:id,name", "academicProgram:id,name", "educationLevel:id,name", "classroom:id,name", "teacher:id,name"],
                "search" => ["name", "code"],
                "filters" => ["academic_year_id", "academic_program_id", "education_level_id", "is_active"],
                "rules" => fn ($model) => [
                    "branch_id" => "nullable|uuid|tenant_exists:branches",
                    "academic_year_id" => "required|uuid|tenant_exists:academic_years",
                    "education_level_id" => "nullable|uuid|tenant_exists:education_levels",
                    "academic_program_id" => "nullable|uuid|tenant_exists:academic_programs",
                    "name" => "required|string|max:100",
                    "slug" => "nullable|string|max:100|tenant_unique:class_groups,slug," . $model?->id,
                    "code" => "nullable|string|max:50",
                    "capacity" => "sometimes|integer|min:1",
                    "shift" => "nullable|in:morning,afternoon,evening,full_time",
                    "room_id" => "nullable|uuid|tenant_exists:classrooms",
                    "teacher_id" => "nullable|uuid|tenant_exists:users",
                    "is_active" => "sometimes|boolean",
                ],
                "prepare" => fn (array $data, $model) => $this->withDefaultBranch($data, $model),
            ],
            "academic-periods" => [
                "model" => AcademicPeriod::class,
                "usedBy" => [[Assessment::class, "academic_period_id", "avaliações"]],
                "paginate" => false,
                "with" => ["academicYear:id,name"],
                "order" => ["start_date", "asc"],
                "filters" => ["academic_year_id", "is_current"],
                "rules" => fn ($model) => [
                    "academic_year_id" => "required|uuid|tenant_exists:academic_years",
                    "name" => "required|string|max:100",
                    "slug" => "nullable|string|max:100",
                    "type" => "required|in:trimester,semester,bimester,quarter,monthly,custom",
                    "start_date" => "required|date",
                    "end_date" => "required|date|after_or_equal:start_date",
                    "is_current" => "sometimes|boolean",
                    "is_grading_period" => "sometimes|boolean",
                ],
                "saved" => fn (AcademicPeriod $period) => $this->keepSingleCurrent($period, ["academic_year_id"]),
            ],
            "course-offerings" => [
                "model" => CourseOffering::class,
                "usedBy" => [[Assessment::class, "course_offering_id", "avaliações"], [Attendance::class, "course_offering_id", "presenças"], [Timetable::class, "course_offering_id", "horários"]],
                "with" => ["subject:id,name,code", "classGroup:id,name,code", "teacher:id,name", "academicYear:id,name"],
                "filters" => ["class_group_id", "subject_id", "teacher_id", "academic_year_id", "is_active"],
                "rules" => fn ($model) => [
                    "class_group_id" => "required|uuid|tenant_exists:class_groups",
                    "subject_id" => "required|uuid|tenant_exists:subjects",
                    "teacher_id" => "nullable|uuid|tenant_exists:users",
                    "name" => "nullable|string|max:255",
                    "code" => "nullable|string|max:50",
                    "credits" => "sometimes|integer|min:0",
                    "hours_per_week" => "sometimes|integer|min:0|max:60",
                    "is_active" => "sometimes|boolean",
                ],
                "prepare" => fn (array $data, $model) => $this->prepareOffering($data, $model),
            ],
        ];
    }

    public function currentPeriod(): JsonResponse
    {
        return response()->json(
            AcademicPeriod::with("academicYear:id,name")->where("is_current", true)->first()
        );
    }

    private function withDefaultBranch(array $data, $model): array
    {
        if (!$model || array_key_exists("branch_id", $data)) {
            $data["branch_id"] = $data["branch_id"] ?? $model?->branch_id ?? Branch::orderByDesc("is_main")->value("id");

            if (!$data["branch_id"]) {
                throw ValidationException::withMessages(["branch_id" => "Crie primeiro uma filial."]);
            }
        }

        return $data;
    }

    /**
     * A oferta herda o ano letivo da turma e os dados em falta da disciplina.
     */
    private function prepareOffering(array $data, ?CourseOffering $model): array
    {
        $classGroup = ClassGroup::findOrFail($data["class_group_id"] ?? $model->class_group_id);
        $subject = Subject::findOrFail($data["subject_id"] ?? $model->subject_id);

        $duplicate = CourseOffering::where("class_group_id", $classGroup->id)
            ->where("subject_id", $subject->id)
            ->when($model, fn ($q) => $q->whereKeyNot($model->id))
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages(["subject_id" => "Esta disciplina já está atribuída à turma."]);
        }

        $data["academic_year_id"] = $classGroup->academic_year_id;

        if (!$model) {
            // Uma oferta removida ocupa a combinação turma/disciplina na base de dados.
            CourseOffering::onlyTrashed()->where("class_group_id", $classGroup->id)
                ->where("subject_id", $subject->id)->forceDelete();

            $data["academic_program_id"] = $classGroup->academic_program_id;
            $data["name"] = $data["name"] ?? "{$subject->name} - {$classGroup->name}";
            $data["code"] = $data["code"] ?? $subject->code;
            $data["credits"] ??= $subject->credits;
            $data["hours_per_week"] ??= $subject->hours_per_week;
        }

        return $data;
    }

    private function keepSingleCurrent($model, array $sameColumns): void
    {
        if ($model->is_current) {
            $model->newQuery()
                ->where("tenant_id", $model->tenant_id)
                ->where($model->only($sameColumns))
                ->whereKeyNot($model->id)
                ->update(["is_current" => false]);
        }
    }
}
