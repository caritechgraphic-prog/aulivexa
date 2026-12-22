<?php

namespace App\Modules\Timetables\Http\Controllers;

use App\Modules\Timetables\Models\Timetable;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Academic\Models\CourseOffering;
use App\Modules\Academic\Models\Classroom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class TimetableController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'class_group_id' => 'sometimes|uuid|exists:class_groups,id',
            'teacher_id' => 'sometimes|uuid|exists:users,id',
            'classroom_id' => 'sometimes|uuid|exists:classrooms,id',
            'day_of_week' => 'sometimes|integer|min:1|max:7',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parametros invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Timetable::query()
            ->with(['classGroup', 'courseOffering.subject', 'teacher', 'classroom'])
            ->where('tenant_id', $request->user()->tenant_id);

        if ($request->class_group_id) {
            $query->where('class_group_id', $request->class_group_id);
        }

        if ($request->teacher_id) {
            $query->where('teacher_id', $request->teacher_id);
        }

        if ($request->classroom_id) {
            $query->where('classroom_id', $request->classroom_id);
        }

        if ($request->day_of_week) {
            $query->where('day_of_week', $request->day_of_week);
        }

        $perPage = $request->per_page ?? 50;
        $timetables = $query->orderBy('day_of_week')->orderBy('start_time')->paginate($perPage);

        return response()->json($timetables);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'class_group_id' => 'required|uuid|exists:class_groups,id',
            'course_offering_id' => 'required|uuid|exists:course_offerings,id',
            'teacher_id' => 'required|uuid|exists:users,id',
            'classroom_id' => 'required|uuid|exists:classrooms,id',
            'day_of_week' => 'required|integer|min:1|max:7',
            'start_time' => 'required|date_format:H:i',
            'end_time' => 'required|date_format:H:i|after:start_time',
            'effective_from' => 'required|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
            'is_recurring' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Verificar conflitos de horario
        $conflicts = $this->checkConflicts($request, null);
        if (!empty($conflicts)) {
            return response()->json([
                'message' => 'Conflito de horario detectado',
                'conflicts' => $conflicts,
            ], 422);
        }

        $timetable = Timetable::create([
            'tenant_id' => $request->user()->tenant_id,
            'class_group_id' => $request->class_group_id,
            'course_offering_id' => $request->course_offering_id,
            'teacher_id' => $request->teacher_id,
            'classroom_id' => $request->classroom_id,
            'day_of_week' => $request->day_of_week,
            'start_time' => $request->start_time,
            'end_time' => $request->end_time,
            'effective_from' => $request->effective_from,
            'effective_until' => $request->effective_until,
            'is_recurring' => $request->is_recurring ?? true,
            'notes' => $request->notes,
        ]);

        return response()->json($timetable->load(['classGroup', 'courseOffering.subject', 'teacher', 'classroom']), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $timetable = Timetable::where('tenant_id', $request->user()->tenant_id)
            ->with(['classGroup', 'courseOffering.subject', 'teacher', 'classroom'])
            ->findOrFail($id);

        return response()->json($timetable);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $timetable = Timetable::where('tenant_id', $request->user()->tenant_id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'class_group_id' => 'sometimes|uuid|exists:class_groups,id',
            'course_offering_id' => 'sometimes|uuid|exists:course_offerings,id',
            'teacher_id' => 'sometimes|uuid|exists:users,id',
            'classroom_id' => 'sometimes|uuid|exists:classrooms,id',
            'day_of_week' => 'sometimes|integer|min:1|max:7',
            'start_time' => 'sometimes|date_format:H:i',
            'end_time' => 'sometimes|date_format:H:i|after:start_time',
            'effective_from' => 'sometimes|date',
            'effective_until' => 'nullable|date|after_or_equal:effective_from',
            'is_recurring' => 'sometimes|boolean',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Verificar conflitos (excluindo o proprio registro)
        $conflicts = $this->checkConflicts($request, $id);
        if (!empty($conflicts)) {
            return response()->json([
                'message' => 'Conflito de horario detectado',
                'conflicts' => $conflicts,
            ], 422);
        }

        $timetable->update($request->only([
            'class_group_id',
            'course_offering_id',
            'teacher_id',
            'classroom_id',
            'day_of_week',
            'start_time',
            'end_time',
            'effective_from',
            'effective_until',
            'is_recurring',
            'notes',
        ]));

        return response()->json($timetable->load(['classGroup', 'courseOffering.subject', 'teacher', 'classroom']));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $timetable = Timetable::where('tenant_id', $request->user()->tenant_id)->findOrFail($id);
        $timetable->delete();

        return response()->json(['message' => 'Horario removido com sucesso']);
    }

    public function byClassGroup(Request $request, string $classGroupId): JsonResponse
    {
        $classGroup = ClassGroup::where('tenant_id', $request->user()->tenant_id)->findOrFail($classGroupId);

        $timetables = Timetable::where('tenant_id', $request->user()->tenant_id)
            ->where('class_group_id', $classGroupId)
            ->with(['courseOffering.subject', 'teacher', 'classroom'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $days = [
            1 => 'Segunda-feira',
            2 => 'Terca-feira',
            3 => 'Quarta-feira',
            4 => 'Quinta-feira',
            5 => 'Sexta-feira',
            6 => 'Sabado',
            7 => 'Domingo',
        ];

        $schedule = [];
        foreach ($days as $key => $name) {
            $schedule[$key] = [
                'day' => $key,
                'name' => $name,
                'slots' => $timetables->get($key, collect())->map(function ($t) {
                    return [
                        'id' => $t->id,
                        'subject' => $t->courseOffering->subject->name ?? 'N/A',
                        'teacher' => $t->teacher->name ?? 'N/A',
                        'classroom' => $t->classroom->name ?? 'N/A',
                        'start_time' => $t->start_time,
                        'end_time' => $t->end_time,
                    ];
                })->values(),
            ];
        }

        return response()->json([
            'class_group' => $classGroup,
            'schedule' => $schedule,
        ]);
    }

    public function byTeacher(Request $request, string $teacherId): JsonResponse
    {
        $teacher = User::where('tenant_id', $request->user()->tenant_id)->findOrFail($teacherId);

        $timetables = Timetable::where('tenant_id', $request->user()->tenant_id)
            ->where('teacher_id', $teacherId)
            ->with(['classGroup', 'courseOffering.subject', 'classroom'])
            ->orderBy('day_of_week')
            ->orderBy('start_time')
            ->get()
            ->groupBy('day_of_week');

        $days = [
            1 => 'Segunda-feira',
            2 => 'Terca-feira',
            3 => 'Quarta-feira',
            4 => 'Quinta-feira',
            5 => 'Sexta-feira',
            6 => 'Sabado',
            7 => 'Domingo',
        ];

        $schedule = [];
        foreach ($days as $key => $name) {
            $schedule[$key] = [
                'day' => $key,
                'name' => $name,
                'slots' => $timetables->get($key, collect())->map(function ($t) {
                    return [
                        'id' => $t->id,
                        'class_group' => $t->classGroup->name ?? 'N/A',
                        'subject' => $t->courseOffering->subject->name ?? 'N/A',
                        'classroom' => $t->classroom->name ?? 'N/A',
                        'start_time' => $t->start_time,
                        'end_time' => $t->end_time,
                    ];
                })->values(),
            ];
        }

        return response()->json([
            'teacher' => $teacher,
            'schedule' => $schedule,
        ]);
    }

    private function checkConflicts(Request $request, ?string $excludeId = null): array
    {
        $conflicts = [];

        // Conflito de professor
        $teacherConflict = Timetable::where('tenant_id', $request->user()->tenant_id)
            ->where('teacher_id', $request->teacher_id)
            ->where('day_of_week', $request->day_of_week)
            ->where(function ($query) use ($request) {
                $query->where('start_time', '<', $request->end_time)
                    ->where('end_time', '>', $request->start_time);
            })
            ->where(function ($query) use ($request) {
                $query->where('effective_from', '<=', $request->effective_from)
                    ->where(function ($q) use ($request) {
                        $q->whereNull('effective_until')
                            ->orWhere('effective_until', '>=', $request->effective_from);
                    });
            })
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->with(['classGroup', 'courseOffering.subject', 'classroom'])
            ->first();

        if ($teacherConflict) {
            $conflicts[] = [
                'type' => 'teacher',
                'message' => 'Professor ja possui aula neste horario',
                'conflicting_timetable' => $teacherConflict,
            ];
        }

        // Conflito de sala
        $classroomConflict = Timetable::where('tenant_id', $request->user()->tenant_id)
            ->where('classroom_id', $request->classroom_id)
            ->where('day_of_week', $request->day_of_week)
            ->where(function ($query) use ($request) {
                $query->where('start_time', '<', $request->end_time)
                    ->where('end_time', '>', $request->start_time);
            })
            ->where(function ($query) use ($request) {
                $query->where('effective_from', '<=', $request->effective_from)
                    ->where(function ($q) use ($request) {
                        $q->whereNull('effective_until')
                            ->orWhere('effective_until', '>=', $request->effective_from);
                    });
            })
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->with(['classGroup', 'courseOffering.subject', 'teacher'])
            ->first();

        if ($classroomConflict) {
            $conflicts[] = [
                'type' => 'classroom',
                'message' => 'Sala ja possui aula neste horario',
                'conflicting_timetable' => $classroomConflict,
            ];
        }

        // Conflito de turma
        $classGroupConflict = Timetable::where('tenant_id', $request->user()->tenant_id)
            ->where('class_group_id', $request->class_group_id)
            ->where('day_of_week', $request->day_of_week)
            ->where(function ($query) use ($request) {
                $query->where('start_time', '<', $request->end_time)
                    ->where('end_time', '>', $request->start_time);
            })
            ->where(function ($query) use ($request) {
                $query->where('effective_from', '<=', $request->effective_from)
                    ->where(function ($q) use ($request) {
                        $q->whereNull('effective_until')
                            ->orWhere('effective_until', '>=', $request->effective_from);
                    });
            })
            ->when($excludeId, fn($q) => $q->where('id', '!=', $excludeId))
            ->with(['courseOffering.subject', 'teacher', 'classroom'])
            ->first();

        if ($classGroupConflict) {
            $conflicts[] = [
                'type' => 'class_group',
                'message' => 'Turma ja possui aula neste horario',
                'conflicting_timetable' => $classGroupConflict,
            ];
        }

        return $conflicts;
    }
}
