<?php

namespace App\Modules\Students\Support;

use App\Models\User;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use Illuminate\Database\Eloquent\Builder;

/**
 * Alunos só veem os próprios dados e encarregados só os dos seus educandos.
 * Os restantes papéis veem todos os alunos da instituição.
 */
final class StudentVisibility
{
    /**
     * @return array<int, string>|null null quando não há restrição
     */
    public static function ids(User $user): ?array
    {
        if ($user->getRoleNames()->diff(["student", "parent"])->isNotEmpty()) {
            return null;
        }

        return Student::where("user_id", $user->id)->pluck("id")
            ->merge(Guardian::where("user_id", $user->id)->pluck("student_id"))
            ->unique()
            ->values()
            ->all();
    }

    public static function apply(Builder $query, User $user, string $column = "student_id"): Builder
    {
        $ids = self::ids($user);

        return $ids === null ? $query : $query->whereIn($column, $ids);
    }
}
