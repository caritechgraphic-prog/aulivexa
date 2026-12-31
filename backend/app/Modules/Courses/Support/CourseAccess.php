<?php

namespace App\Modules\Courses\Support;

use App\Models\User;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Courses\Models\Course;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;

/**
 * Quem vê o quê: a gestão vê todos os cursos, o professor os seus e o aluno os
 * publicados para a sua turma ou para toda a escola.
 */
final class CourseAccess
{
    public static function isStaff(User $user): bool
    {
        return $user->can("courses.edit");
    }

    public static function visible(User $user): Builder
    {
        $query = Course::query();

        if ($user->can("courses.manage")) {
            return $query;
        }

        if (self::isStaff($user)) {
            return $query->where("instructor_id", $user->id);
        }

        // Só alunos ativos da instituição.
        $students = Student::where("user_id", $user->id)->where("status", "active")->pluck("id");
        if ($students->isEmpty()) {
            return $query->whereRaw("1 = 0");
        }

        $groups = AcademicEnrollment::whereIn("student_id", $students)->where("status", "active")->pluck("class_group_id");

        return $query->where("is_published", true)->where(fn ($q) => $q
            ->whereDoesntHave("classGroups")
            ->orWhereHas("classGroups", fn ($group) => $group->whereIn("class_groups.id", $groups)));
    }

    /** Alunos a quem o curso se destina. */
    public static function audience(Course $course): Builder
    {
        $groups = $course->classGroups()->pluck("class_groups.id");

        return Student::query()->where("tenant_id", $course->tenant_id)->where("status", "active")
            ->when($groups->isNotEmpty(), fn ($q) => $q->whereHas("enrollments", fn ($enrollment) => $enrollment
                ->where("status", "active")->whereIn("class_group_id", $groups)));
    }
}
