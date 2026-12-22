<?php

namespace App\Modules\Teachers\Http\Controllers;

use App\Modules\Teachers\Models\Teacher;
use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class TeacherController extends Controller
{
    /**
     * Listar professores
     */
    public function index(Request $request): JsonResponse
    {
        $query = Teacher::with(['user', 'branch']);

        // Filtros
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('department')) {
            $query->where('department', $request->department);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $teachers = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($teachers);
    }

    /**
     * Criar novo professor
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:M,F,O',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'employee_number' => 'required|string|max:50|unique:teachers,employee_number',
            'hire_date' => 'required|date',
            'qualification' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:100',
            'branch_id' => 'nullable|uuid|exists:branches,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        return DB::transaction(function () use ($request) {
            $tenantId = $request->header('X-Tenant-ID');
            $tenant = Tenant::find($tenantId);

            $branchId = $request->branch_id ?? $tenant?->branches()->where('is_main', true)->first()?->id;

            $user = User::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'name' => $request->name,
                'email' => $request->email,
                'password' => Hash::make($request->password),
                'phone' => $request->phone,
                'birth_date' => $request->birth_date,
                'gender' => $request->gender,
                'document_type' => $request->document_type,
                'document_number' => $request->document_number,
                'address' => $request->address,
                'is_active' => true,
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
            ]);

            $user->assignRole('teacher');

            $teacher = Teacher::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'user_id' => $user->id,
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'employee_number' => $request->employee_number,
                'hire_date' => $request->hire_date,
                'qualification' => $request->qualification,
                'specialization' => $request->specialization,
                'department' => $request->department,
                'status' => 'active',
            ]);

            return response()->json([
                'message' => 'Professor criado com sucesso',
                'teacher' => $teacher->load('user', 'branch'),
            ], 201);
        });
    }

    /**
     * Mostrar professor específico
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $teacher = Teacher::with(['user', 'branch', 'documents', 'leaves', 'evaluations', 'payroll'])->find($id);

        if (!$teacher) {
            return response()->json([
                'message' => 'Professor não encontrado',
            ], 404);
        }

        return response()->json($teacher);
    }

    /**
     * Atualizar professor
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $teacher = Teacher::with('user')->find($id);

        if (!$teacher) {
            return response()->json([
                'message' => 'Professor não encontrado',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $teacher->user_id,
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:M,F,O',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'employee_number' => 'sometimes|string|max:50|unique:teachers,employee_number,' . $id,
            'hire_date' => 'nullable|date',
            'qualification' => 'nullable|string|max:255',
            'specialization' => 'nullable|string|max:255',
            'department' => 'nullable|string|max:100',
            'status' => 'sometimes|in:active,inactive,on_leave,terminated',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $teacher->user->update($request->only([
            'name', 'email', 'phone', 'birth_date', 'gender',
            'document_type', 'document_number', 'address'
        ]));

        $teacher->update($request->only([
            'employee_number', 'hire_date', 'qualification',
            'specialization', 'department', 'status'
        ]));

        return response()->json([
            'message' => 'Professor atualizado com sucesso',
            'teacher' => $teacher->load('user', 'branch'),
        ]);
    }

    /**
     * Deletar professor
     */
    public function destroy(string $id): JsonResponse
    {
        $teacher = Teacher::find($id);

        if (!$teacher) {
            return response()->json([
                'message' => 'Professor não encontrado',
            ], 404);
        }

        $teacher->user->delete();
        $teacher->delete();

        return response()->json([
            'message' => 'Professor removido com sucesso',
        ]);
    }
}
