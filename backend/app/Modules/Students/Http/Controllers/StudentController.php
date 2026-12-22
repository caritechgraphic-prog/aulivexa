<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\StudentDocument;
use App\Modules\Students\Models\StudentMedicalInfo;
use App\Modules\Students\Models\StudentAcademicHistory;
use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Branch;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\AcademicEnrollment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class StudentController extends Controller
{
    /**
     * Listar alunos
     */
    public function index(Request $request): JsonResponse
    {
        $query = Student::with(['user', 'guardians', 'branch', 'classGroup', 'academicYear']);

        // Filtros
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('class_group_id')) {
            $query->where('class_group_id', $request->class_group_id);
        }

        if ($request->has('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $students = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 15));

        return response()->json($students);
    }

    /**
     * Criar novo aluno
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
            'class_group_id' => 'nullable|uuid|exists:class_groups,id',
            'academic_year_id' => 'nullable|uuid|exists:academic_years,id',
            'status' => 'sometimes|in:active,inactive,transferred,graduated,dropped,suspended',
            'guardians' => 'nullable|array',
            'guardians.*.name' => 'required_with:guardians|string|max:255',
            'guardians.*.email' => 'required_with:guardians|email',
            'guardians.*.phone' => 'nullable|string|max:20',
            'guardians.*.relationship' => 'required_with:guardians|string|max:50',
            'guardians.*.is_main' => 'nullable|boolean',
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

            $branchId = $tenant?->branches()->where('is_main', true)->first()?->id;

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

            $user->assignRole('student');

            $student = Student::create([
                'id' => \Illuminate\Support\Str::uuid(),
                'user_id' => $user->id,
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'class_group_id' => $request->class_group_id,
                'academic_year_id' => $request->academic_year_id,
                'status' => $request->status ?? 'active',
            ]);

            // Criar responsáveis se fornecidos
            if ($request->has('guardians')) {
                foreach ($request->guardians as $index => $guardianData) {
                    Guardian::create([
                        'id' => \Illuminate\Support\Str::uuid(),
                        'student_id' => $student->id,
                        'name' => $guardianData['name'],
                        'email' => $guardianData['email'],
                        'phone' => $guardianData['phone'] ?? null,
                        'relationship' => $guardianData['relationship'],
                        'is_main' => $guardianData['is_main'] ?? ($index === 0),
                    ]);
                }
            }

            return response()->json([
                'message' => 'Aluno criado com sucesso',
                'student' => $student->load('user', 'guardians', 'branch', 'classGroup', 'academicYear'),
            ], 201);
        });
    }

    /**
     * Mostrar aluno específico
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $student = Student::with([
            'user', 'guardians', 'branch', 'classGroup', 'academicYear',
            'documents', 'medicalInfo', 'academicHistory', 'enrollments'
        ])->find($id);

        if (!$student) {
            return response()->json([
                'message' => 'Aluno não encontrado',
            ], 404);
        }

        return response()->json($student);
    }

    /**
     * Atualizar aluno
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $student = Student::with('user')->find($id);

        if (!$student) {
            return response()->json([
                'message' => 'Aluno não encontrado',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $student->user_id,
            'phone' => 'nullable|string|max:20',
            'birth_date' => 'nullable|date',
            'gender' => 'nullable|in:M,F,O',
            'document_type' => 'nullable|string|max:50',
            'document_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'class_group_id' => 'nullable|uuid|exists:class_groups,id',
            'academic_year_id' => 'nullable|uuid|exists:academic_years,id',
            'status' => 'sometimes|in:active,inactive,transferred,graduated,dropped,suspended',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $student->user->update($request->only([
            'name', 'email', 'phone', 'birth_date', 'gender',
            'document_type', 'document_number', 'address'
        ]));

        $student->update($request->only([
            'class_group_id', 'academic_year_id', 'status'
        ]));

        return response()->json([
            'message' => 'Aluno atualizado com sucesso',
            'student' => $student->load('user', 'guardians', 'branch', 'classGroup', 'academicYear'),
        ]);
    }

    /**
     * Deletar aluno
     */
    public function destroy(string $id): JsonResponse
    {
        $student = Student::find($id);

        if (!$student) {
            return response()->json([
                'message' => 'Aluno não encontrado',
            ], 404);
        }

        $student->user->delete();
        $student->delete();

        return response()->json([
            'message' => 'Aluno removido com sucesso',
        ]);
    }

    /**
     * Matricular aluno
     */
    public function enroll(Request $request, string $id): JsonResponse
    {
        $student = Student::find($id);

        if (!$student) {
            return response()->json([
                'message' => 'Aluno não encontrado',
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'class_group_id' => 'required|uuid|exists:class_groups,id',
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Verificar se já está matriculado neste ano
        $existingEnrollment = AcademicEnrollment::where('student_id', $id)
            ->where('academic_year_id', $request->academic_year_id)
            ->first();

        if ($existingEnrollment) {
            return response()->json([
                'message' => 'Aluno já matriculado neste ano letivo',
            ], 422);
        }

        $enrollment = AcademicEnrollment::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'student_id' => $id,
            'class_group_id' => $request->class_group_id,
            'academic_year_id' => $request->academic_year_id,
            'enrollment_date' => now(),
            'status' => 'active',
        ]);

        // Atualizar aluno
        $student->update([
            'class_group_id' => $request->class_group_id,
            'academic_year_id' => $request->academic_year_id,
            'status' => 'active',
        ]);

        return response()->json([
            'message' => 'Matrícula realizada com sucesso',
            'enrollment' => $enrollment->load('classGroup', 'academicYear'),
        ], 201);
    }
}
