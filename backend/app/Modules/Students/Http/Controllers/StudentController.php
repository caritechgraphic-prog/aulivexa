<?php

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Enrollments\Services\EnrollmentService;
use App\Modules\Students\Models\Guardian;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Support\StudentVisibility;
use App\Modules\Subscriptions\Services\PlanLimits;
use App\Modules\Users\Services\UserAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    private const RELATIONS = ["guardians", "branch:id,name,slug", "classGroup:id,name,code", "academicYear:id,name"];
    private const STATUSES = "active,inactive,transferred,graduated,dropped,suspended";

    public function __construct(
        private readonly UserAccountService $accounts,
        private readonly EnrollmentService $enrollments,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        $query = StudentVisibility::apply(Student::with(self::RELATIONS), $request->user(), "id");

        foreach (["class_group_id", "academic_year_id", "status"] as $column) {
            $query->when($request->query($column), fn ($q, $value) => $q->where($column, $value));
        }

        $query->when($request->query("search"), function ($q, $term) {
            $term = "%" . mb_strtolower($term) . "%";
            $q->where(fn ($w) => $w
                ->whereRaw("lower(student_number) like ?", [$term])
                ->orWhereHas("user", fn ($user) => $user->where(fn ($u) => $u
                    ->whereRaw("lower(name) like ?", [$term])
                    ->orWhereRaw("lower(email) like ?", [$term]))));
        });

        return response()->json($query->latest()->paginate((int) $request->query("per_page", 15)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            "name" => "required|string|max:255",
            "email" => "required|email|max:255|unique:users,email",
            "password" => "nullable|string|min:8",
            ...$this->profileRules(),
            "student_number" => "nullable|string|max:50|tenant_unique:students,student_number",
            "entry_date" => "nullable|date",
            "class_group_id" => "nullable|uuid|tenant_exists:class_groups",
            "status" => "sometimes|in:" . self::STATUSES,
            "guardians" => "nullable|array",
            "guardians.*.name" => "required|string|max:255",
            "guardians.*.email" => "nullable|email",
            "guardians.*.phone" => "nullable|string|max:20",
            "guardians.*.relationship" => "required|string|max:50",
            "guardians.*.is_primary" => "nullable|boolean",
            "guardians.*.user_id" => "nullable|uuid|tenant_exists:users",
        ]);
        PlanLimits::ensure("max_students", Student::count(), "alunos");

        $student = DB::transaction(function () use ($data) {
            $user = $this->accounts->create($data, "student");
            $student = Student::create([
                "user_id" => $user->id,
                "branch_id" => $user->branch_id,
                "student_number" => $data["student_number"] ?? $this->nextNumber(),
                "entry_date" => $data["entry_date"] ?? today(),
                "status" => $data["status"] ?? "active",
            ]);

            foreach ($data["guardians"] ?? [] as $index => $guardian) {
                Guardian::create([
                    ...$guardian,
                    "student_id" => $student->id,
                    "is_primary" => $guardian["is_primary"] ?? $index === 0,
                ]);
            }

            if (!empty($data["class_group_id"])) {
                $this->enrollments->enroll($student, ClassGroup::findOrFail($data["class_group_id"]));
            }

            return $student;
        });

        return response()->json([
            "message" => "Aluno criado com sucesso",
            "student" => $student->refresh()->load(self::RELATIONS),
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(
            StudentVisibility::apply(Student::query(), $request->user(), "id")
                ->with([
                    ...self::RELATIONS, "documents", "medicalInfo", "academicHistory",
                    "enrollments.classGroup:id,name", "enrollments.academicYear:id,name",
                ])
                ->findOrFail($id)
        );
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $student = Student::findOrFail($id);
        $data = $request->validate([
            "name" => "sometimes|required|string|max:255",
            "email" => "sometimes|required|email|max:255|unique:users,email,{$student->user_id}",
            ...$this->profileRules(),
            "student_number" => "sometimes|required|string|max:50|tenant_unique:students,student_number,{$id}",
            "status" => "sometimes|in:" . self::STATUSES,
        ]);

        DB::transaction(function () use ($student, $data) {
            $this->accounts->updateProfile($student->user, $data);
            $student->update(Arr::only($data, ["student_number", "status"]));
        });

        return response()->json([
            "message" => "Aluno atualizado com sucesso",
            "student" => $student->refresh()->load(self::RELATIONS),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $student = Student::findOrFail($id);

        DB::transaction(function () use ($student) {
            $active = AcademicEnrollment::where("student_id", $student->id)->where("status", "active")->get();

            foreach ($active as $enrollment) {
                $enrollment->update(["status" => "cancelled"]);
                $this->enrollments->refreshCount($enrollment->class_group_id);
            }

            $user = $student->user;
            $student->delete();

            if ($user) {
                $this->accounts->delete($user);
            }
        });

        return response()->json(["message" => "Aluno removido com sucesso"]);
    }

    public function enroll(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(["class_group_id" => "required|uuid|tenant_exists:class_groups"]);
        $enrollment = $this->enrollments->enroll(
            Student::findOrFail($id),
            ClassGroup::findOrFail($data["class_group_id"])
        );

        return response()->json([
            "message" => "Matrícula realizada com sucesso",
            "enrollment" => $enrollment->load("classGroup:id,name", "academicYear:id,name"),
        ], 201);
    }

    public function addGuardian(Request $request, string $id): JsonResponse
    {
        $student = Student::findOrFail($id);
        $data = $request->validate([
            "name" => "required|string|max:255",
            "relationship" => "required|string|max:50",
            "email" => "nullable|email",
            "phone" => "nullable|string|max:20",
            "user_id" => "nullable|uuid|tenant_exists:users",
        ]);
        $guardian = Guardian::create([
            ...$data,
            "student_id" => $student->id,
            "is_primary" => !$student->guardians()->exists(),
        ]);

        return response()->json($guardian, 201);
    }

    public function removeGuardian(string $id, string $guardianId): JsonResponse
    {
        Student::findOrFail($id)->guardians()->findOrFail($guardianId)->delete();

        return response()->json(["message" => "Encarregado removido com sucesso"]);
    }

    private function profileRules(): array
    {
        return [
            "phone" => "nullable|string|max:20",
            "birth_date" => "nullable|date|before_or_equal:today",
            "gender" => "nullable|in:M,F,O",
            "document_type" => "nullable|string|max:50",
            "document_number" => "nullable|string|max:50",
            "address" => "nullable|string",
        ];
    }

    /**
     * Número sequencial por ano: 20260001, 20260002...
     */
    private function nextNumber(): string
    {
        $year = now()->format("Y");
        $next = Student::withTrashed()->where("student_number", "like", "{$year}%")->count();

        do {
            $number = $year . str_pad((string) ++$next, 4, "0", STR_PAD_LEFT);
        } while (Student::where("student_number", $number)->exists());

        return $number;
    }
}
