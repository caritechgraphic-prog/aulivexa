<?php

namespace App\Modules\Enrollments\Services;

use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Students\Models\Student;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Regras de matrícula: uma por aluno e ano letivo, dentro da capacidade da
 * turma, mantendo sincronizados o aluno e a contagem de alunos da turma.
 */
class EnrollmentService
{
    public function enroll(Student $student, ClassGroup $classGroup, array $data = []): AcademicEnrollment
    {
        return DB::transaction(function () use ($student, $classGroup, $data) {
            $existing = AcademicEnrollment::where("student_id", $student->id)
                ->where("academic_year_id", $classGroup->academic_year_id)
                ->first();

            if ($existing && $existing->status === "active") {
                throw ValidationException::withMessages([
                    "student_id" => "Aluno já matriculado neste ano letivo",
                ]);
            }

            $this->ensureCapacity($classGroup);

            $enrollment = $existing ?? new AcademicEnrollment([
                "student_id" => $student->id,
                "academic_year_id" => $classGroup->academic_year_id,
            ]);
            $enrollment->fill([
                "enrollment_date" => today(),
                "enrollment_type" => $existing ? "re-enrollment" : "new",
                ...array_filter(Arr::only($data, ["enrollment_date", "enrollment_type", "previous_school", "notes"])),
                "class_group_id" => $classGroup->id,
                "status" => "active",
            ])->save();

            $this->sync($enrollment, "active");

            return $enrollment;
        });
    }

    public function transfer(AcademicEnrollment $enrollment, ClassGroup $target, ?string $reason): AcademicEnrollment
    {
        return DB::transaction(function () use ($enrollment, $target, $reason) {
            if ($enrollment->status !== "active") {
                throw ValidationException::withMessages(["enrollment" => "A matrícula não está ativa"]);
            }

            if ($target->academic_year_id !== $enrollment->academic_year_id || $target->id === $enrollment->class_group_id) {
                throw ValidationException::withMessages([
                    "new_class_group_id" => "Escolha outra turma do mesmo ano letivo",
                ]);
            }

            $this->ensureCapacity($target);
            $previous = $enrollment->class_group_id;
            $enrollment->update([
                "class_group_id" => $target->id,
                "notes" => $this->appendNote($enrollment->notes, "Transferência", $reason),
            ]);
            $this->sync($enrollment, "active");
            $this->refreshCount($previous);

            return $enrollment;
        });
    }

    public function drop(AcademicEnrollment $enrollment, ?string $reason): AcademicEnrollment
    {
        return DB::transaction(function () use ($enrollment, $reason) {
            $enrollment->update([
                "status" => "dropped",
                "notes" => $this->appendNote($enrollment->notes, "Desistência", $reason),
            ]);
            $this->sync($enrollment, "dropped");

            return $enrollment;
        });
    }

    public function sync(AcademicEnrollment $enrollment, string $studentStatus): void
    {
        $active = $enrollment->status === "active";
        Student::whereKey($enrollment->student_id)->update([
            "class_group_id" => $active ? $enrollment->class_group_id : null,
            "academic_year_id" => $active ? $enrollment->academic_year_id : null,
            "status" => $studentStatus,
        ]);
        $this->refreshCount($enrollment->class_group_id);
    }

    public function refreshCount(?string $classGroupId): void
    {
        ClassGroup::whereKey($classGroupId)->update([
            "current_students" => AcademicEnrollment::where("class_group_id", $classGroupId)
                ->where("status", "active")
                ->count(),
        ]);
    }

    private function ensureCapacity(ClassGroup $classGroup): void
    {
        $enrolled = AcademicEnrollment::where("class_group_id", $classGroup->id)->where("status", "active")->count();

        if ($enrolled >= $classGroup->capacity) {
            throw ValidationException::withMessages([
                "class_group_id" => "A turma {$classGroup->name} já atingiu a capacidade máxima",
            ]);
        }
    }

    private function appendNote(?string $notes, string $label, ?string $reason): ?string
    {
        return $reason ? trim("{$notes}\n{$label} (" . today()->format("d/m/Y") . "): {$reason}") : $notes;
    }
}
