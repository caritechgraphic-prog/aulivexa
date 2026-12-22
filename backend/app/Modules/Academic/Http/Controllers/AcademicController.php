<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Modules\Academic\Models\EducationLevel;
use App\Modules\Academic\Models\AcademicProgram;
use App\Modules\Academic\Models\ProgramVersion;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\CurriculumItem;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\CourseOffering;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class AcademicController extends Controller
{
    /**
     * Listar níveis de ensino
     */
    public function indexEducationLevels(Request $request): JsonResponse
    {
        $levels = EducationLevel::where('tenant_id', $request->header('X-Tenant-ID'))
            ->orderBy('order')
            ->get();

        return response()->json($levels);
    }

    /**
     * Criar nível de ensino
     */
    public function storeEducationLevel(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:100|unique:education_levels,slug,NULL,id,tenant_id,' . $request->header('X-Tenant-ID'),
            'description' => 'nullable|string',
            'order' => 'required|integer',
            'duration_years' => 'required|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $level = EducationLevel::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'order' => $request->order,
            'duration_years' => $request->duration_years,
        ]);

        return response()->json([
            'message' => 'Nível de ensino criado com sucesso',
            'education_level' => $level,
        ], 201);
    }

    /**
     * Listar programas acadêmicos
     */
    public function indexAcademicPrograms(Request $request): JsonResponse
    {
        $programs = AcademicProgram::where('tenant_id', $request->header('X-Tenant-ID'))
            ->with('educationLevel')
            ->orderBy('name')
            ->paginate($request->get('per_page', 15));

        return response()->json($programs);
    }

    /**
     * Criar programa acadêmico
     */
    public function storeAcademicProgram(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'education_level_id' => 'required|uuid|exists:education_levels,id',
            'name' => 'required|string|max:255',
            'slug' => 'required|string|max:100|unique:academic_programs,slug,NULL,id,tenant_id,' . $request->header('X-Tenant-ID'),
            'description' => 'nullable|string',
            'total_credits' => 'nullable|integer|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $program = AcademicProgram::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'education_level_id' => $request->education_level_id,
            'name' => $request->name,
            'slug' => $request->slug,
            'description' => $request->description,
            'total_credits' => $request->total_credits,
            'status' => $request->status ?? 'active',
        ]);

        return response()->json([
            'message' => 'Programa acadêmico criado com sucesso',
            'academic_program' => $program->load('educationLevel'),
        ], 201);
    }

    /**
     * Listar disciplinas
     */
    public function indexSubjects(Request $request): JsonResponse
    {
        $query = Subject::where('tenant_id', $request->header('X-Tenant-ID'));

        if ($request->has('education_level_id')) {
            $query->where('education_level_id', $request->education_level_id);
        }

        $subjects = $query->with('educationLevel')
            ->orderBy('name')
            ->paginate($request->get('per_page', 15));

        return response()->json($subjects);
    }

    /**
     * Criar disciplina
     */
    public function storeSubject(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'education_level_id' => 'required|uuid|exists:education_levels,id',
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:subjects,code,NULL,id,tenant_id,' . $request->header('X-Tenant-ID'),
            'description' => 'nullable|string',
            'credits' => 'nullable|integer|min:0',
            'workload' => 'nullable|integer|min:0',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $subject = Subject::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'education_level_id' => $request->education_level_id,
            'name' => $request->name,
            'code' => $request->code,
            'description' => $request->description,
            'credits' => $request->credits,
            'workload' => $request->workload,
            'status' => $request->status ?? 'active',
        ]);

        return response()->json([
            'message' => 'Disciplina criada com sucesso',
            'subject' => $subject->load('educationLevel'),
        ], 201);
    }

    /**
     * Listar turmas
     */
    public function indexClassGroups(Request $request): JsonResponse
    {
        $query = ClassGroup::where('tenant_id', $request->header('X-Tenant-ID'))
            ->with(['academicYear', 'programVersion', 'mainTeacher', 'classroom']);

        if ($request->has('academic_year_id')) {
            $query->where('academic_year_id', $request->academic_year_id);
        }

        if ($request->has('program_version_id')) {
            $query->where('program_version_id', $request->program_version_id);
        }

        $classGroups = $query->orderBy('name')
            ->paginate($request->get('per_page', 15));

        return response()->json($classGroups);
    }

    /**
     * Criar turma
     */
    public function storeClassGroup(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
            'program_version_id' => 'required|uuid|exists:program_versions,id',
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:50|unique:class_groups,slug,NULL,id,tenant_id,' . $request->header('X-Tenant-ID'),
            'capacity' => 'nullable|integer|min:1',
            'classroom_id' => 'nullable|uuid|exists:classrooms,id',
            'main_teacher_id' => 'nullable|uuid|exists:teachers,id',
            'shift' => 'required|in:morning,afternoon,evening,full_time',
            'status' => 'sometimes|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $classGroup = ClassGroup::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'academic_year_id' => $request->academic_year_id,
            'program_version_id' => $request->program_version_id,
            'name' => $request->name,
            'slug' => $request->slug,
            'capacity' => $request->capacity,
            'classroom_id' => $request->classroom_id,
            'main_teacher_id' => $request->main_teacher_id,
            'shift' => $request->shift,
            'status' => $request->status ?? 'active',
        ]);

        return response()->json([
            'message' => 'Turma criada com sucesso',
            'class_group' => $classGroup->load('academicYear', 'programVersion', 'mainTeacher', 'classroom'),
        ], 201);
    }

    /**
     * Listar salas de aula
     */
    public function indexClassrooms(Request $request): JsonResponse
    {
        $classrooms = Classroom::where('tenant_id', $request->header('X-Tenant-ID'))
            ->where('branch_id', $request->header('X-Branch-ID') ?? $request->input('branch_id'))
            ->orderBy('name')
            ->get();

        return response()->json($classrooms);
    }

    /**
     * Criar sala de aula
     */
    public function storeClassroom(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|uuid|exists:branches,id',
            'name' => 'required|string|max:100',
            'code' => 'required|string|max:20|unique:classrooms,code,NULL,id,tenant_id,' . $request->header('X-Tenant-ID'),
            'capacity' => 'nullable|integer|min:1',
            'type' => 'nullable|in:classroom,lab,auditorium,gym,library,other',
            'resources' => 'nullable|array',
            'status' => 'sometimes|in:active,inactive,maintenance',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $classroom = Classroom::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'branch_id' => $request->branch_id,
            'name' => $request->name,
            'code' => $request->code,
            'capacity' => $request->capacity,
            'type' => $request->type ?? 'classroom',
            'resources' => $request->resources ?? [],
            'status' => $request->status ?? 'active',
        ]);

        return response()->json([
            'message' => 'Sala de aula criada com sucesso',
            'classroom' => $classroom,
        ], 201);
    }

    /**
     * Listar períodos acadêmicos
     */
    public function indexAcademicPeriods(Request $request): JsonResponse
    {
        $periods = AcademicPeriod::where('tenant_id', $request->header('X-Tenant-ID'))
            ->where('academic_year_id', $request->academic_year_id)
            ->orderBy('start_date')
            ->get();

        return response()->json($periods);
    }

    /**
     * Criar período acadêmico
     */
    public function storeAcademicPeriod(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'academic_year_id' => 'required|uuid|exists:academic_years,id',
            'name' => 'required|string|max:100',
            'slug' => 'required|string|max:50|unique:academic_periods,slug,NULL,id,tenant_id,' . $request->header('X-Tenant-ID'),
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'type' => 'required|in:trimester,semester,bimester,quarter,custom',
            'is_grading_period' => 'nullable|boolean',
            'status' => 'sometimes|in:active,inactive,completed',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Dados inválidos',
                'errors' => $validator->errors(),
            ], 422);
        }

        $period = AcademicPeriod::create([
            'id' => \Illuminate\Support\Str::uuid(),
            'tenant_id' => $request->header('X-Tenant-ID'),
            'academic_year_id' => $request->academic_year_id,
            'name' => $request->name,
            'slug' => $request->slug,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
            'type' => $request->type,
            'is_grading_period' => $request->is_grading_period ?? false,
            'status' => $request->status ?? 'active',
        ]);

        return response()->json([
            'message' => 'Período acadêmico criado com sucesso',
            'academic_period' => $period,
        ], 201);
    }
}
