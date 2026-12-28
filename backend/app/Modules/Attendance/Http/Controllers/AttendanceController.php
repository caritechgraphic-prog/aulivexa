<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Modules\Attendance\Models\Attendance;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Academic\Models\CourseOffering;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Modules\Students\Support\StudentVisibility;
use App\Modules\Core\Support\TenantContext;
use App\Http\Controllers\Controller;

class AttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'academic_enrollment_id' => 'sometimes|uuid|tenant_exists:academic_enrollments',
            'course_offering_id' => 'sometimes|uuid|tenant_exists:course_offerings',
            'class_group_id' => 'sometimes|uuid|tenant_exists:class_groups',
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date',
            'status' => 'sometimes|in:present,absent,late,justified_absent,excused',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parâmetros inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Attendance::query()
            ->with(['academicEnrollment.student', 'courseOffering.subject', 'teacher:id,name,email', 'justifiedByUser:id,name']);

        $ids = StudentVisibility::ids($request->user());

        if ($ids !== null) {
            $query->whereHas('academicEnrollment', fn ($q) => $q->whereIn('student_id', $ids));
        }

        if ($request->class_group_id) {
            $query->whereHas('academicEnrollment', fn ($q) => $q->where('class_group_id', $request->class_group_id));
        }

        if ($request->academic_enrollment_id) {
            $query->where('academic_enrollment_id', $request->academic_enrollment_id);
        }

        if ($request->course_offering_id) {
            $query->where('course_offering_id', $request->course_offering_id);
        }

        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $perPage = $request->per_page ?? 20;
        $attendances = $query->orderBy('date', 'desc')->paginate($perPage);

        return response()->json($attendances);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'academic_enrollment_id' => 'required|uuid|tenant_exists:academic_enrollments',
            'course_offering_id' => 'required|uuid|tenant_exists:course_offerings',
            'date' => 'required|date_format:Y-m-d',
            'status' => 'required|in:present,absent,late,justified_absent,excused',
            'justification' => 'nullable|string',
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        if (!$this->belongsToClass([$request->academic_enrollment_id], $request->course_offering_id)) {
            return response()->json(['message' => 'O aluno não pertence à turma desta disciplina'], 422);
        }

        $existing = Attendance::query()
            ->where('academic_enrollment_id', $request->academic_enrollment_id)
            ->where('course_offering_id', $request->course_offering_id)
            ->where('date', $request->date)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Já existe registro de presença para este aluno nesta disciplina nesta data',
            ], 422);
        }

        $attendance = Attendance::create([
            'tenant_id' => TenantContext::id(),
            'academic_enrollment_id' => $request->academic_enrollment_id,
            'course_offering_id' => $request->course_offering_id,
            'teacher_id' => $request->user()->id,
            'date' => $request->date,
            'status' => $request->status,
            'justification' => $request->justification,
            'check_in_time' => $request->check_in_time,
            'check_out_time' => $request->check_out_time,
            'notes' => $request->notes,
        ]);

        return response()->json($attendance->load(['academicEnrollment.student', 'courseOffering.subject', 'teacher:id,name,email']), 201);
    }

    /**
     * Chamada da turma: cria ou atualiza a presença de vários alunos.
     */
    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'course_offering_id' => 'required|uuid|tenant_exists:course_offerings',
            'date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'records' => 'required|array|min:1|max:500',
            'records.*.academic_enrollment_id' => 'required|uuid|distinct',
            'records.*.status' => 'required|in:present,absent,late,justified_absent,excused',
            'records.*.notes' => 'nullable|string',
        ]);

        if (!$this->belongsToClass(array_column($data['records'], 'academic_enrollment_id'), $data['course_offering_id'])) {
            return response()->json(['message' => 'Há alunos que não pertencem à turma desta disciplina'], 422);
        }

        DB::transaction(function () use ($data, $request) {
            foreach ($data['records'] as $record) {
                $attendance = Attendance::firstOrNew([
                    'academic_enrollment_id' => $record['academic_enrollment_id'],
                    'course_offering_id' => $data['course_offering_id'],
                    'date' => $data['date'],
                ]);
                $attendance->fill([
                    'status' => $record['status'],
                    'notes' => $record['notes'] ?? $attendance->notes,
                    'teacher_id' => $request->user()->id,
                ])->save();
            }
        });

        return response()->json(['message' => 'Presenças registradas com sucesso', 'count' => count($data['records'])]);
    }

    private function belongsToClass(array $enrollmentIds, string $offeringId): bool
    {
        $classGroupId = CourseOffering::whereKey($offeringId)->value('class_group_id');

        return AcademicEnrollment::whereIn('id', $enrollmentIds)
            ->where('class_group_id', $classGroupId)
            ->count() === count($enrollmentIds);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::query()
            ->with(['academicEnrollment.student', 'courseOffering.subject', 'teacher:id,name,email', 'justifiedByUser:id,name'])
            ->when(StudentVisibility::ids($request->user()) !== null, fn ($q) => $q->whereHas(
                'academicEnrollment',
                fn ($e) => $e->whereIn('student_id', StudentVisibility::ids($request->user()))
            ))
            ->findOrFail($id);

        return response()->json($attendance);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::query()->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:present,absent,late,justified_absent,excused',
            'justification' => 'nullable|string',
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $attendance->update($request->only([
            'status',
            'justification',
            'check_in_time',
            'check_out_time',
            'notes',
        ]));

        return response()->json($attendance->load(['academicEnrollment.student', 'courseOffering.subject', 'teacher:id,name,email']));
    }

    public function justify(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::query()->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'justification' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $attendance->update([
            'status' => 'justified_absent',
            'justification' => $request->justification,
            'justified_by' => $request->user()->id,
            'justified_at' => now(),
        ]);

        return response()->json($attendance->load(['academicEnrollment.student', 'courseOffering.subject', 'teacher:id,name,email', 'justifiedByUser:id,name']));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::query()->findOrFail($id);
        $attendance->delete();

        return response()->json(['message' => 'Presença removida com sucesso']);
    }

    public function reportByClassGroup(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'class_group_id' => 'required|uuid|tenant_exists:class_groups',
            'course_offering_id' => 'required|uuid|tenant_exists:course_offerings',
            'date_from' => 'required|date',
            'date_to' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parâmetros inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $enrollments = AcademicEnrollment::query()
            ->where('class_group_id', $request->class_group_id)
            ->where('status', 'active')
            ->with('student')
            ->get();

        $attendances = Attendance::query()
            ->where('course_offering_id', $request->course_offering_id)
            ->whereBetween('date', [$request->date_from, $request->date_to])
            ->whereIn('academic_enrollment_id', $enrollments->pluck('id'))
            ->get()
            ->groupBy('academic_enrollment_id');

        $report = $enrollments->map(function ($enrollment) use ($attendances) {
            $studentAttendances = $attendances->get($enrollment->id, collect());
            $total = $studentAttendances->count();
            $present = $studentAttendances->where('status', 'present')->count();
            $absent = $studentAttendances->where('status', 'absent')->count();
            $late = $studentAttendances->where('status', 'late')->count();
            $justified = $studentAttendances->where('status', 'justified_absent')->count();
            $excused = $studentAttendances->where('status', 'excused')->count();

            return [
                'student' => $enrollment->student,
                'enrollment_id' => $enrollment->id,
                'total_classes' => $total,
                'present' => $present,
                'absent' => $absent,
                'late' => $late,
                'justified_absent' => $justified,
                'excused' => $excused,
                'attendance_rate' => $total > 0 ? round((($present + $late + $justified + $excused) / $total) * 100, 2) : 0,
                'records' => $studentAttendances->values(),
            ];
        });

        return response()->json([
            'class_group_id' => $request->class_group_id,
            'course_offering_id' => $request->course_offering_id,
            'period' => [
                'from' => $request->date_from,
                'to' => $request->date_to,
            ],
            'students' => $report,
        ]);
    }
}
