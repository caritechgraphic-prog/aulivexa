<?php

namespace App\Modules\Attendance\Http\Controllers;

use App\Modules\Attendance\Models\AttendanceDiscipline;
use App\Modules\Students\Support\StudentVisibility;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Modules\Core\Support\TenantContext;
use App\Http\Controllers\Controller;

class AttendanceDisciplineController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'sometimes|uuid|tenant_exists:students',
            'type' => 'sometimes|in:warning,detention,suspension,expulsion,other',
            'severity' => 'sometimes|in:low,medium,high,critical',
            'date_from' => 'sometimes|date',
            'date_to' => 'sometimes|date',
            'resolved' => 'sometimes|boolean',
            'per_page' => 'sometimes|integer|min:1|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Parâmetros inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $query = AttendanceDiscipline::query()
            ->with(['student', 'reportedByUser:id,name', 'resolvedByUser:id,name']);

        StudentVisibility::apply($query, $request->user());

        if ($request->student_id) {
            $query->where('student_id', $request->student_id);
        }

        if ($request->type) {
            $query->where('type', $request->type);
        }

        if ($request->severity) {
            $query->where('severity', $request->severity);
        }

        if ($request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        if ($request->has('resolved')) {
            if ($request->resolved) {
                $query->whereNotNull('resolved_at');
            } else {
                $query->whereNull('resolved_at');
            }
        }

        $perPage = $request->per_page ?? 20;
        $disciplines = $query->orderBy('date', 'desc')->paginate($perPage);

        return response()->json($disciplines);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'student_id' => 'required|uuid|tenant_exists:students',
            'date' => 'required|date',
            'type' => 'required|in:warning,detention,suspension,expulsion,other',
            'severity' => 'required|in:low,medium,high,critical',
            'description' => 'required|string',
            'location' => 'nullable|string',
            'witnesses' => 'nullable|array',
            'action_taken' => 'nullable|string',
            'action_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $discipline = AttendanceDiscipline::create([
            'tenant_id' => TenantContext::id(),
            'student_id' => $request->student_id,
            'reported_by' => $request->user()->id,
            'date' => $request->date,
            'type' => $request->type,
            'severity' => $request->severity,
            'description' => $request->description,
            'location' => $request->location,
            'witnesses' => $request->witnesses,
            'action_taken' => $request->action_taken,
            'action_date' => $request->action_date,
            'notes' => $request->notes,
        ]);

        return response()->json($discipline->load(['student', 'reportedByUser:id,name']), 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $discipline = StudentVisibility::apply(AttendanceDiscipline::query(), $request->user())
            ->with(['student', 'reportedByUser:id,name', 'resolvedByUser:id,name'])
            ->findOrFail($id);

        return response()->json($discipline);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $discipline = AttendanceDiscipline::query()->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'type' => 'sometimes|in:warning,detention,suspension,expulsion,other',
            'severity' => 'sometimes|in:low,medium,high,critical',
            'description' => 'sometimes|string',
            'location' => 'nullable|string',
            'witnesses' => 'nullable|array',
            'action_taken' => 'nullable|string',
            'action_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $discipline->update($request->only([
            'type',
            'severity',
            'description',
            'location',
            'witnesses',
            'action_taken',
            'action_date',
            'notes',
        ]));

        return response()->json($discipline->load(['student', 'reportedByUser:id,name', 'resolvedByUser:id,name']));
    }

    public function resolve(Request $request, string $id): JsonResponse
    {
        $discipline = AttendanceDiscipline::query()->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'action_taken' => 'required|string',
            'notes' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $discipline->update([
            'action_taken' => $request->action_taken,
            'resolved_by' => $request->user()->id,
            'resolved_at' => now(),
            'notes' => $request->notes ?? $discipline->notes,
        ]);

        return response()->json($discipline->load(['student', 'reportedByUser:id,name', 'resolvedByUser:id,name']));
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $discipline = AttendanceDiscipline::query()->findOrFail($id);
        $discipline->delete();

        return response()->json(['message' => 'Registro disciplinar removido com sucesso']);
    }
}
