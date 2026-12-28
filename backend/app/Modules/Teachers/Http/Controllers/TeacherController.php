<?php

namespace App\Modules\Teachers\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Subscriptions\Services\PlanLimits;
use App\Modules\Teachers\Models\Teacher;
use App\Modules\Users\Services\UserAccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class TeacherController extends Controller
{
    private const RELATIONS = ["user", "branch:id,name,slug"];
    private const EMPLOYMENT = ["employee_number", "hire_date", "qualification", "specialization", "department", "branch_id", "status"];

    public function __construct(private readonly UserAccountService $accounts)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $request->validate(["per_page" => "sometimes|integer|min:1|max:200"]);
        $query = Teacher::with(self::RELATIONS);

        foreach (["department", "status"] as $column) {
            $query->when($request->query($column), fn ($q, $value) => $q->where($column, $value));
        }

        $query->when($request->query("search"), function ($q, $term) {
            $term = "%" . mb_strtolower($term) . "%";
            $q->where(fn ($w) => $w
                ->whereRaw("lower(employee_number) like ?", [$term])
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
            ...$this->commonRules(),
            "employee_number" => "required|string|max:50|tenant_unique:teachers,employee_number",
            "hire_date" => "required|date",
        ]);
        PlanLimits::ensure("max_teachers", Teacher::count(), "professores");

        $teacher = DB::transaction(function () use ($data) {
            $user = $this->accounts->create($data, "teacher");

            return Teacher::create([
                "status" => "active",
                ...Arr::only($data, self::EMPLOYMENT),
                "user_id" => $user->id,
                "branch_id" => $user->branch_id,
            ]);
        });

        return response()->json([
            "message" => "Professor criado com sucesso",
            "teacher" => $teacher->refresh()->load(self::RELATIONS),
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $relations = $request->user()->can("teachers.edit")
            ? [...self::RELATIONS, "documents", "leaves", "evaluations", "payroll"]
            : self::RELATIONS;

        return response()->json(Teacher::with($relations)->findOrFail($id));
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $teacher = Teacher::with("user")->findOrFail($id);
        $data = $request->validate([
            "name" => "sometimes|required|string|max:255",
            "email" => "sometimes|required|email|max:255|unique:users,email,{$teacher->user_id}",
            ...$this->commonRules(),
            "employee_number" => "sometimes|required|string|max:50|tenant_unique:teachers,employee_number,{$id}",
            "hire_date" => "sometimes|required|date",
        ]);

        DB::transaction(function () use ($teacher, $data) {
            $this->accounts->updateProfile($teacher->user, $data);
            $teacher->update(Arr::only($data, self::EMPLOYMENT));
        });

        return response()->json([
            "message" => "Professor atualizado com sucesso",
            "teacher" => $teacher->refresh()->load(self::RELATIONS),
        ]);
    }

    public function destroy(string $id): JsonResponse
    {
        $teacher = Teacher::with("user")->findOrFail($id);

        DB::transaction(function () use ($teacher) {
            $user = $teacher->user;
            $teacher->delete();

            if ($user) {
                $this->accounts->delete($user);
            }
        });

        return response()->json(["message" => "Professor removido com sucesso"]);
    }

    private function commonRules(): array
    {
        return [
            "phone" => "nullable|string|max:20",
            "birth_date" => "nullable|date|before_or_equal:today",
            "gender" => "nullable|in:M,F,O",
            "document_type" => "nullable|string|max:50",
            "document_number" => "nullable|string|max:50",
            "address" => "nullable|string",
            "qualification" => "nullable|string|max:255",
            "specialization" => "nullable|string|max:255",
            "department" => "nullable|string|max:100",
            "branch_id" => "sometimes|required|uuid|tenant_exists:branches",
            "status" => "sometimes|in:active,inactive,on_leave,terminated",
        ];
    }
}
