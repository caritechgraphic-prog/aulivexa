<?php

namespace App\Modules\Enrollments\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Academic\Models\AcademicEnrollment;
use App\Modules\Academic\Models\ClassGroup;
use App\Modules\Enrollments\Services\EnrollmentService;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Support\StudentVisibility;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EnrollmentController extends Controller
{
    private const RELATIONS = ["student", "classGroup:id,name,code", "academicYear:id,name"];

    public function __construct(private readonly EnrollmentService $enrollments)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        $query = StudentVisibility::apply(AcademicEnrollment::with(self::RELATIONS), $request->user());

        foreach (["student_id", "class_group_id", "academic_year_id", "status"] as $column) {
            $query->when($request->query($column), fn ($q, $value) => $q->where($column, $value));
        }

        $query->when($request->query("search"), fn ($q, $term) => $q->whereHas(
            "student.user",
            fn ($user) => $user->whereRaw("lower(name) like ?", ["%" . mb_strtolower($term) . "%"])
        ));

        return response()->json($query->latest("enrollment_date")->paginate((int) $request->query("per_page", 15)));
    }

    public function show(Request $request, string $id): JsonResponse
    {
        return response()->json(
            StudentVisibility::apply(AcademicEnrollment::with(self::RELATIONS), $request->user())->findOrFail($id)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            "student_id" => "required|uuid|tenant_exists:students",
            "class_group_id" => "required|uuid|tenant_exists:class_groups",
            "enrollment_date" => "nullable|date",
            "enrollment_type" => "nullable|in:new,returning,transfer,re-enrollment",
            "previous_school" => "nullable|string|max:255",
            "notes" => "nullable|string",
        ]);
        $enrollment = $this->enrollments->enroll(
            Student::findOrFail($data["student_id"]),
            ClassGroup::findOrFail($data["class_group_id"]),
            $data
        );

        return response()->json($enrollment->load(self::RELATIONS), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $enrollment = AcademicEnrollment::findOrFail($id);
        $enrollment->update($request->validate([
            "enrollment_date" => "sometimes|required|date",
            "enrollment_type" => "sometimes|required|in:new,returning,transfer,re-enrollment",
            "previous_school" => "nullable|string|max:255",
            "notes" => "nullable|string",
        ]));

        return response()->json($enrollment->load(self::RELATIONS));
    }

    public function transfer(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            "new_class_group_id" => "required|uuid|tenant_exists:class_groups",
            "reason" => "nullable|string|max:1000",
        ]);
        $enrollment = $this->enrollments->transfer(
            AcademicEnrollment::findOrFail($id),
            ClassGroup::findOrFail($data["new_class_group_id"]),
            $data["reason"] ?? null
        );

        return response()->json($enrollment->load(self::RELATIONS));
    }

    public function drop(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(["reason" => "nullable|string|max:1000"]);
        $enrollment = $this->enrollments->drop(AcademicEnrollment::findOrFail($id), $data["reason"] ?? null);

        return response()->json($enrollment->load(self::RELATIONS));
    }

    public function reenroll(Request $request, string $id): JsonResponse
    {
        $data = $request->validate(["class_group_id" => "required|uuid|tenant_exists:class_groups"]);
        $enrollment = $this->enrollments->enroll(
            AcademicEnrollment::findOrFail($id)->student()->firstOrFail(),
            ClassGroup::findOrFail($data["class_group_id"]),
            ["enrollment_type" => "re-enrollment"]
        );

        return response()->json($enrollment->load(self::RELATIONS), 201);
    }
}
