<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Modules\Attendance\Models\Attendance;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Academic\Models\CourseOffering;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class AttendanceController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'academic_enrollment_id' => 'sometimes|uuid|exists:academic_enrollments,id',
            'course_offering_id' => 'sometimes|uuid|exists:course_offerings,id',
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date',
            'status' => 'sometimes|in:present,absent,late,justified_absent,excused',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parametros invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = Attendance::query()
            ->with(['academicEnrollment.student', 'courseOffering.subject', 'teacher', 'justifiedBy'])
            ->where('tenant_id', $request->user()->tenant_id);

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
            'academic_enrollment_id' => 'required|uuid|exists:academic_enrollments,id',
            'course_offering_id' => 'required|uuid|exists:course_offerings,id',
            'date' => 'required|date',
            'status' => 'required|in:present,absent,late,justified_absent,excused',
            'justification' => 'nullable|string',
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $existing = Attendance::where('tenant_id', $request->user()->tenant_id)
            ->where('academic_enrollment_id', $request->academic_enrollment_id)
            ->where('course_offering_id', $request->course_offering_id)
            ->where('date', $request->date)
            ->first();

        if ($existing) {
            return response()->json([
                'message' => 'Ja existe registro de presenca para este aluno nesta disciplina nesta data',
            ], 422);
        }

        $attendance = Attendance::create([
            'tenant_id' => $request->user()->tenant_id,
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

        return response()->json($attendance->load(['academicEnrollment.student', 'courseOffering.subject', 'teacher']), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::where('tenant_id', $request->user()->tenant_id)
            ->with(['academicEnrollment.student', 'courseOffering.subject', 'teacher', 'justifiedBy'])
            ->findOrFail($id);

        return response()->json($attendance);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::where('tenant_id', $request->user()->tenant_id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'status' => 'sometimes|in:present,absent,late,justified_absent,excused',
            'justification' => 'nullable|string',
            'check_in_time' => 'nullable|date_format:H:i',
            'check_out_time' => 'nullable|date_format:H:i',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados invalidos',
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

        return response()->json($attendance->load(['academicEnrollment.student', 'courseOffering.subject', 'teacher']));
    }

    public function justify(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::where('tenant_id', $request->user()->tenant_id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'justification' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $attendance->update([
            'status' => 'justified_absent',
            'justification' => $request->justification,
            'justified_by' => $request->user()->id,
            'justified_at' => now(),
        ]);

        return response()->json($attendance->load(['academicEnrollment.student', 'courseOffering.subject', 'teacher', 'justifiedBy']));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $attendance = Attendance::where('tenant_id', $request->user()->tenant_id)->findOrFail($id);
        $attendance->delete();

        return response()->json(['message' => 'Presenca removida com sucesso']);
    }

    public function reportByClassGroup(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'class_group_id' => 'required|uuid|exists:class_groups,id',
            'course_offering_id' => 'required|uuid|exists:course_offerings,id',
            'date_from' => 'required|date',
            'date_to' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parametros invalidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $enrollments = AcademicEnrollment::where('tenant_id', $request->user()->tenant_id)
            ->where('class_group_id', $request->class_group_id)
            ->where('status', 'active')
            ->with('student')
            ->get();

        $attendances = Attendance::where('tenant_id', $request->user()->tenant_id)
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
                'records' => $studentAttendances,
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
