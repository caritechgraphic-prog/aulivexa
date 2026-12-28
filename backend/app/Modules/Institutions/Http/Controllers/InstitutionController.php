<?php

namespace App\Modules\Institutions\Http\Controllers;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Support\ModuleAccess;
use App\Modules\Finance\Models\ExpenseCategory;
use App\Modules\Users\Services\UserAccountService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Http\Controllers\Controller;

class InstitutionController extends Controller
{
    private const EXPENSE_CATEGORIES = ["Salários", "Material escolar", "Manutenção", "Água e energia", "Transporte", "Outros"];

    public function __construct(private readonly UserAccountService $accounts)
    {
    }

    /**
     * Listar todas as instituições (Super Admin)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Tenant::query();

        // Filtros
        if ($request->filled("search")) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where("name", "like", "%{$search}%")
                  ->orWhere("slug", "like", "%{$search}%")
                  ->orWhere("email", "like", "%{$search}%");
            });
        }

        if ($request->filled("status")) {
            $query->where("status", $request->status);
        }

        $institutions = $query->withCount(["branches", "users"])
            ->orderBy("created_at", "desc")
            ->paginate($request->get("per_page", 15));

        return response()->json($institutions);
    }

    /**
     * Criar nova instituição
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            "name" => "required|string|max:255",
            "slug" => "required|string|max:100|unique:tenants,slug",
            "email" => "required|email|unique:tenants,email",
            "phone" => "nullable|string|max:20",
            "address" => "nullable|string",
            "logo" => "nullable|string",
            "settings" => "nullable|array",
            "status" => "sometimes|in:active,suspended,trial,cancelled",
            "trial_ends_at" => "nullable|date",
            "domain" => "nullable|string|unique:domains,domain",
            "admin" => "nullable|array",
            "admin.name" => "required_with:admin|string|max:255",
            "admin.email" => "required_with:admin|email|unique:users,email",
            "admin.password" => "required_with:admin|string|min:8",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Dados inválidos",
                "errors" => $validator->errors(),
            ], 422);
        }

        return DB::transaction(function () use ($request) {
            $tenant = Tenant::create([
                "id" => Str::uuid(),
                "name" => $request->name,
                "slug" => $request->slug,
                "email" => $request->email,
                "phone" => $request->phone,
                "address" => $request->address,
                "logo" => $request->logo,
                "settings" => $request->settings ?? [],
                "status" => $request->status ?? "trial",
                "trial_ends_at" => $request->trial_ends_at,
            ]);

            // Criar domínio se fornecido
            if ($request->domain) {
                $tenant->domains()->create([
                    "domain" => $request->domain,
                ]);
            }

            // Criar filial principal
            $mainBranch = Branch::create([
                "id" => Str::uuid(),
                "tenant_id" => $tenant->id,
                "name" => $request->name . " - Sede",
                "slug" => "sede",
                "email" => $request->email,
                "phone" => $request->phone,
                "address" => $request->address,
                "is_main" => true,
                "status" => "active",
            ]);

            // Criar admin da instituição se fornecido
            if ($request->admin) {
                $this->accounts->create([...$request->admin, "branch_id" => $mainBranch->id], "admin", $tenant->id);
            }

            // Criar ano letivo padrão
            $currentYear = date("Y");
            $tenant->academicYears()->create([
                "id" => Str::uuid(),
                "tenant_id" => $tenant->id,
                "branch_id" => $mainBranch->id,
                "name" => $currentYear,
                "slug" => $currentYear,
                "start_date" => $currentYear . "-01-01",
                "end_date" => $currentYear . "-12-31",
                "is_current" => true,
                "status" => "active",
            ]);

            foreach (self::EXPENSE_CATEGORIES as $category) {
                ExpenseCategory::create([
                    "tenant_id" => $tenant->id,
                    "name" => $category,
                    "slug" => Str::slug($category),
                ]);
            }

            return response()->json([
                "message" => "Instituição criada com sucesso",
                "institution" => $tenant->load("branches", "domains", "academicYears"),
            ], 201);
        });
    }

    /**
     * Mostrar instituição específica
     */
    public function show(Request $request, string $id): JsonResponse
    {
        $tenant = Tenant::with(["branches", "domains", "academicYears", "users.user:id,name,email,is_active"])->find($id);

        if (!$tenant) {
            return response()->json([
                "message" => "Instituição não encontrada",
            ], 404);
        }

        return response()->json($tenant);
    }

    /**
     * Atualizar instituição
     */
    public function update(Request $request, string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return response()->json([
                "message" => "Instituição não encontrada",
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            "name" => "sometimes|string|max:255",
            "slug" => "sometimes|string|max:100|unique:tenants,slug," . $id,
            "email" => "sometimes|email|unique:tenants,email," . $id,
            "phone" => "nullable|string|max:20",
            "address" => "nullable|string",
            "logo" => "nullable|string",
            "settings" => "nullable|array",
            "status" => "sometimes|in:active,suspended,trial,cancelled",
            "trial_ends_at" => "nullable|date",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Dados inválidos",
                "errors" => $validator->errors(),
            ], 422);
        }

        $tenant->update($request->only([
            "name", "slug", "email", "phone", "address",
            "logo", "settings", "status", "trial_ends_at"
        ]));

        return response()->json([
            "message" => "Instituição atualizada com sucesso",
            "institution" => $tenant->load("branches", "domains"),
        ]);
    }

    /**
     * Módulos da instituição que podem ser ligados ou desligados
     */
    public function modules(string $id): JsonResponse
    {
        return response()->json(["modules" => ModuleAccess::configurable(Tenant::findOrFail($id)->id)]);
    }

    /**
     * Definir os módulos ligados; os restantes ficam desligados
     */
    public function updateModules(Request $request, string $id): JsonResponse
    {
        $tenant = Tenant::findOrFail($id);
        $data = $request->validate([
            "modules" => "present|array",
            "modules.*" => ["string", Rule::in(array_column(ModuleAccess::configurable($tenant->id), "name"))],
        ]);

        ModuleAccess::update($tenant->id, $data["modules"]);

        return response()->json(["modules" => ModuleAccess::configurable($tenant->id)]);
    }

    /**
     * Deletar instituição
     */
    public function destroy(string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return response()->json([
                "message" => "Instituição não encontrada",
            ], 404);
        }

        $tenant->domains()->delete();
        $tenant->delete();

        return response()->json([
            "message" => "Instituição removida com sucesso",
        ]);
    }

    /**
     * Ativar instituição
     */
    public function activate(string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return response()->json([
                "message" => "Instituição não encontrada",
            ], 404);
        }

        $tenant->update(["status" => "active"]);

        return response()->json([
            "message" => "Instituição ativada com sucesso",
            "institution" => $tenant,
        ]);
    }

    /**
     * Suspender instituição
     */
    public function suspend(string $id): JsonResponse
    {
        $tenant = Tenant::find($id);

        if (!$tenant) {
            return response()->json([
                "message" => "Instituição não encontrada",
            ], 404);
        }

        $tenant->update(["status" => "suspended"]);

        return response()->json([
            "message" => "Instituição suspensa com sucesso",
            "institution" => $tenant,
        ]);
    }
}

