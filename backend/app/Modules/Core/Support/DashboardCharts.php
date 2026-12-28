<?php

namespace App\Modules\Core\Support;

use App\Models\User;
use App\Modules\Assessments\Models\Assessment;
use App\Modules\Attendance\Models\Attendance;
use App\Modules\Core\Models\Tenant;
use App\Modules\Finance\Models\Payment;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Support\StudentVisibility;
use App\Modules\Timetables\Models\Timetable;
use Illuminate\Database\Eloquent\Builder;

/**
 * Séries e listas apresentadas no dashboard.
 */
final class DashboardCharts
{
    private const MONTHS = 6;

    /** Alunos ativos, acumulados pela data de entrada. */
    public static function studentGrowth(): array
    {
        return self::cumulative(Student::where("status", "active"), "entry_date");
    }

    /** Alunos ativos por nível de ensino da turma atual. */
    public static function studentsByLevel(): array
    {
        return Student::query()->toBase()
            ->where("students.status", "active")
            ->leftJoin("class_groups", "class_groups.id", "=", "students.class_group_id")
            ->leftJoin("education_levels", "education_levels.id", "=", "class_groups.education_level_id")
            ->groupBy("education_levels.name")
            ->selectRaw("education_levels.name as label, count(*) as value")
            ->orderByDesc("value")
            ->get()
            ->map(fn ($row) => ["label" => $row->label ?? "Sem nível", "value" => (int) $row->value])
            ->all();
    }

    /** Pagamentos recebidos em cada mês. */
    public static function revenue(): array
    {
        $months = self::months();
        $totals = array_fill_keys($months, 0.0);
        $rows = Payment::where("status", "completed")->where("payment_date", ">=", "{$months[0]}-01")
            ->toBase()->groupBy("payment_date")->selectRaw("payment_date as day, sum(amount) as total")->get();

        foreach ($rows as $row) {
            $month = substr($row->day, 0, 7);
            if (isset($totals[$month])) {
                $totals[$month] += (float) $row->total;
            }
        }

        return self::points($totals);
    }

    public static function institutionGrowth(): array
    {
        return self::cumulative(Tenant::query(), "created_at");
    }

    public static function institutionsByStatus(): array
    {
        return Tenant::query()->toBase()->groupBy("status")->selectRaw("status as label, count(*) as value")
            ->orderByDesc("value")->get()
            ->map(fn ($row) => ["label" => $row->label, "value" => (int) $row->value])->all();
    }

    /** Aulas de hoje: as do professor, as das turmas dos alunos visíveis ou todas. */
    public static function classesToday(User $user): Builder
    {
        $today = today()->toDateString();
        $students = StudentVisibility::ids($user);

        return Timetable::query()
            ->where("day_of_week", now()->dayOfWeekIso)
            ->where("effective_from", "<=", $today)
            ->where(fn ($q) => $q->whereNull("effective_until")->orWhere("effective_until", ">=", $today))
            ->when($students !== null, fn ($q) => $q->whereIn("class_group_id", Student::whereIn("id", $students)->select("class_group_id")))
            ->when($user->hasRole("teacher"), fn ($q) => $q->where("teacher_id", $user->id));
    }

    public static function classList(Builder $classes): array
    {
        return $classes->with(["classGroup:id,name", "courseOffering.subject:id,name", "classroom:id,name", "teacher:id,name"])
            ->orderBy("start_time")->limit(6)->get()
            ->map(fn (Timetable $class) => [
                "id" => $class->id,
                "start_time" => $class->start_time,
                "end_time" => $class->end_time,
                "subject" => $class->courseOffering?->subject?->name,
                "class_group" => $class->classGroup?->name,
                "classroom" => $class->classroom?->name,
                "teacher" => $class->teacher?->name,
            ])->all();
    }

    public static function upcomingAssessments(): int
    {
        return Assessment::whereBetween("date", [today()->toDateString(), today()->addDays(7)->toDateString()])->count();
    }

    public static function absencesToday(): int
    {
        return Attendance::where("date", today()->toDateString())->where("status", "absent")->count();
    }

    private static function cumulative(Builder $query, string $column): array
    {
        $months = self::months();
        $days = $query->toBase()->whereNotNull($column)->groupBy($column)->selectRaw("{$column} as day, count(*) as total")->get();

        return self::points(collect($months)->mapWithKeys(fn ($month) => [
            $month => (int) $days->filter(fn ($row) => substr($row->day, 0, 7) <= $month)->sum("total"),
        ])->all());
    }

    /** @return array<int, string> últimos meses em "Y-m", do mais antigo ao atual */
    private static function months(): array
    {
        return array_map(
            fn ($back) => now()->startOfMonth()->subMonths($back)->format("Y-m"),
            range(self::MONTHS - 1, 0)
        );
    }

    private static function points(array $values): array
    {
        return array_map(fn ($month, $value) => ["month" => $month, "value" => round($value, 2)], array_keys($values), $values);
    }
}
