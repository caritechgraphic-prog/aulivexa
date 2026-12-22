<?php

namespace App\Modules\Institutions\Http\Controllers;

use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Branch;
use App\Models\User;
use App\Modules\Core\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\Controller;

class InstitutionController extends Controller
{
    /**
     * Listar todas as instituições (Super Admin)
     */
    public function index(Request $request): JsonResponse
    {
        $query = Tenant::query();

        // Filtros
        if ($request->has("search")) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where("name", "like", "%{$search}%")
                  ->orWhere("slug", "like", "%{$search}%")
                  ->orWhere("email", "like", "%{$search}%");
            });
        }

        if ($request->has("status")) {
            $query->where("status", $request->status);
        }

        $institutions = $query->with(["branches", "users"])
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
            "domain" => "sometimes|string|unique:domains,domain",
            "admin" => "sometimes|array",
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
                "id" => \Illuminate\Support\Str::uuid(),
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
                "id" => \Illuminate\Support\Str::uuid(),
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
                $adminUser = User::create([
                    "name" => $request->admin["name"],
                    "email" => $request->admin["email"],
                    "password" => Hash::make($request->admin["password"]),
                    "is_active" => true,
                    "tenant_id" => $tenant->id,
                    "branch_id" => $mainBranch->id,
                ]);

                TenantUser::create([
                    "tenant_id" => $tenant->id,
                    "user_id" => $adminUser->id,
                    "branch_id" => $mainBranch->id,
                    "role" => "admin",
                    "is_active" => true,
                ]);

                $adminUser->assignRole("admin");
            }

            // Criar ano letivo padrão
            $currentYear = date("Y");
            $tenant->academicYears()->create([
                "id" => \Illuminate\Support\Str::uuid(),
                "tenant_id" => $tenant->id,
                "branch_id" => $mainBranch->id,
                "name" => $currentYear,
                "slug" => strtolower($currentYear),
                "start_date" => $currentYear . "-01-01",
                "end_date" => $currentYear . "-12-31",
                "is_current" => true,
                "status" => "active",
            ]);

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
        $tenant = Tenant::with(["branches", "domains", "academicYears", "users.roles"])->find($id);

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

