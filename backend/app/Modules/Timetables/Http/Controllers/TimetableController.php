<?php

namespace App\Modules\Timetables\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Academic\Models\CourseOffering;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Timetables\Models\Timetable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TimetableController extends Controller
{
    private const RELATIONS = ["classGroup", "courseOffering.subject", "teacher:id,name,email", "classroom"];

    private const DAYS = [
        1 => "Segunda-feira",
        2 => "Terça-feira",
        3 => "Quarta-feira",
        4 => "Quinta-feira",
        5 => "Sexta-feira",
        6 => "Sábado",
        7 => "Domingo",
    ];

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        $query = Timetable::with(self::RELATIONS);

        foreach (["class_group_id", "teacher_id", "classroom_id", "day_of_week"] as $column) {
            $query->when($request->query($column), fn ($q, $value) => $q->where($column, $value));
        }

        return response()->json($query->orderBy("day_of_week")
            ->orderBy("start_time")
            ->paginate((int) $request->query("per_page", 50)));
    }

    public function store(Request $request): JsonResponse
    {
        $slot = new Timetable(["is_recurring" => true, ...$request->validate($this->rules())]);

        return $this->save($slot, 201);
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Timetable::with(self::RELATIONS)->findOrFail($id));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $slot = Timetable::findOrFail($id);
        $slot->fill($request->validate(array_map(fn ($rule) => "sometimes|{$rule}", $this->rules())));

        return $this->save($slot);
    }

    public function destroy(string $id): JsonResponse
    {
        Timetable::findOrFail($id)->delete();

        return response()->json(["message" => "Horário removido com sucesso"]);
    }

    public function byClassGroup(string $classGroupId): JsonResponse
    {
        return response()->json([
            "class_group" => ClassGroup::findOrFail($classGroupId),
            "schedule" => $this->schedule("class_group_id", $classGroupId),
        ]);
    }

    public function byTeacher(string $teacherId): JsonResponse
    {
        $teacher = User::where("tenant_id", TenantContext::id())->findOrFail($teacherId, ["id", "name", "email"]);

        return response()->json([
            "teacher" => $teacher,
            "schedule" => $this->schedule("teacher_id", $teacherId),
        ]);
    }

    private function rules(): array
    {
        return [
            "class_group_id" => "required|uuid|tenant_exists:class_groups",
            "course_offering_id" => "required|uuid|tenant_exists:course_offerings",
            "teacher_id" => "required|uuid|tenant_exists:users",
            "classroom_id" => "required|uuid|tenant_exists:classrooms",
            "day_of_week" => "required|integer|min:1|max:7",
            "start_time" => "required|date_format:H:i",
            "end_time" => "required|date_format:H:i",
            "effective_from" => "required|date",
            "effective_until" => "nullable|date",
            "is_recurring" => "sometimes|boolean",
            "notes" => "nullable|string",
        ];
    }

    private function save(Timetable $slot, int $status = 200): JsonResponse
    {
        if ($slot->end_time <= $slot->start_time) {
            throw ValidationException::withMessages(["end_time" => "O fim deve ser depois do início."]);
        }

        if ($slot->effective_until && $slot->effective_until->lt($slot->effective_from)) {
            throw ValidationException::withMessages(["effective_until" => "A data final deve ser posterior à inicial."]);
        }

        if (!CourseOffering::whereKey($slot->course_offering_id)->where("class_group_id", $slot->class_group_id)->exists()) {
            throw ValidationException::withMessages(["course_offering_id" => "Esta disciplina não é lecionada na turma."]);
        }

        if ($conflicts = $this->conflicts($slot)) {
            return response()->json([
                "message" => "Conflito de horário: " . implode("; ", array_column($conflicts, "message")),
                "conflicts" => $conflicts,
            ], 422);
        }

        $slot->save();

        return response()->json($slot->load(self::RELATIONS), $status);
    }

    private function conflicts(Timetable $slot): array
    {
        $checks = [
            "teacher_id" => ["teacher", "Professor já possui aula neste horário"],
            "classroom_id" => ["classroom", "Sala já possui aula neste horário"],
            "class_group_id" => ["class_group", "Turma já possui aula neste horário"],
        ];
        $conflicts = [];

        foreach ($checks as $column => [$type, $message]) {
            $existing = Timetable::with(self::RELATIONS)
                ->where($column, $slot->{$column})
                ->where("day_of_week", $slot->day_of_week)
                ->where("start_time", "<", $slot->end_time)
                ->where("end_time", ">", $slot->start_time)
                ->where(fn ($q) => $q->whereNull("effective_until")
                    ->orWhere("effective_until", ">=", $slot->effective_from->toDateString()))
                ->when($slot->effective_until, fn ($q, $until) => $q->where("effective_from", "<=", $until->toDateString()))
                ->when($slot->exists, fn ($q) => $q->whereKeyNot($slot->id))
                ->first();

            if ($existing) {
                $conflicts[] = ["type" => $type, "message" => $message, "conflicting_timetable" => $existing];
            }
        }

        return $conflicts;
    }

    private function schedule(string $column, string $id): Collection
    {
        $slots = Timetable::with(self::RELATIONS)
            ->where($column, $id)
            ->where(fn ($q) => $q->whereNull("effective_until")->orWhere("effective_until", ">=", today()->toDateString()))
            ->orderBy("start_time")
            ->get()
            ->groupBy("day_of_week");

        return collect(self::DAYS)->map(fn (string $name, int $day) => [
            "day" => $day,
            "name" => $name,
            "slots" => $slots->get($day, collect())->map(fn (Timetable $slot) => [
                "id" => $slot->id,
                "class_group" => $slot->classGroup->name ?? "N/A",
                "subject" => $slot->courseOffering->subject->name ?? "N/A",
                "teacher" => $slot->teacher->name ?? "N/A",
                "classroom" => $slot->classroom->name ?? "N/A",
                "start_time" => $slot->start_time,
                "end_time" => $slot->end_time,
            ])->values(),
        ]);
    }
}
