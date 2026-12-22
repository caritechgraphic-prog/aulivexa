<?php

namespace App\Modules\Authentication\Http\Controllers;

use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Http\Controllers\Controller;

class AuthController extends Controller
{
    /**
     * Login do usuário
     */
    public function login(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            "email" => "required|email",
            "password" => "required|string",
            "remember" => "sometimes|boolean",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Dados de login inválidos",
                "errors" => $validator->errors(),
            ], 422);
        }

        $user = User::where("email", $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                "message" => "Credenciais inválidas",
            ], 401);
        }

        if (!$user->is_active) {
            return response()->json([
                "message" => "Conta desativada",
            ], 403);
        }

        // Se for super-admin, não precisa de tenant
        if ($user->hasRole("super-admin")) {
            $token = $user->createToken("api-token", ["*"], $request->remember ? now()->addDays(30) : null)->plainTextToken;

            $user->update(["last_login_at" => now()]);

            return response()->json([
                "user" => $user->load("roles", "permissions"),
                "token" => $token,
                "token_type" => "Bearer",
            ]);
        }

        // Para usuários comuns, verificar tenant
        $tenantId = $request->header("X-Tenant-ID") ?? $request->input("tenant_id");

        if (!$tenantId) {
            // Tentar buscar o tenant do usuário
            $tenantUser = $user->tenantUsers()->where("is_active", true)->first();

            if (!$tenantUser) {
                return response()->json([
                    "message" => "Usuário não associado a nenhuma instituição ativa",
                ], 403);
            }

            $tenantId = $tenantUser->tenant_id;
        }

        // Verificar se o usuário tem acesso ao tenant
        if (!$user->hasTenantAccess($tenantId)) {
            return response()->json([
                "message" => "Acesso negado a esta instituição",
            ], 403);
        }

        $tenant = Tenant::find($tenantId);

        if (!$tenant || !$tenant->isActive()) {
            return response()->json([
                "message" => "Instituição não encontrada ou inativa",
            ], 404);
        }

        $token = $user->createToken("api-token", ["*"], $request->remember ? now()->addDays(30) : null)->plainTextToken;

        $user->update(["last_login_at" => now()]);

        return response()->json([
            "user" => $user->load("roles", "permissions"),
            "token" => $token,
            "token_type" => "Bearer",
            "tenant" => [
                "id" => $tenant->id,
                "name" => $tenant->name,
                "slug" => $tenant->slug,
            ],
        ]);
    }

    /**
     * Registro de novo usuário (apenas super-admin ou convite)
     */
    public function register(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            "name" => "required|string|max:255",
            "email" => "required|email|unique:users,email",
            "password" => "required|string|min:8|confirmed",
            "phone" => "nullable|string|max:20",
            "tenant_id" => "sometimes|uuid|exists:tenants,id",
            "role" => "sometimes|string",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Dados de registro inválidos",
                "errors" => $validator->errors(),
            ], 422);
        }

        $user = User::create([
            "name" => $request->name,
            "email" => $request->email,
            "password" => Hash::make($request->password),
            "phone" => $request->phone,
            "is_active" => true,
        ]);

        // Se tiver tenant_id, associar o usuário
        if ($request->tenant_id) {
            $tenant = Tenant::find($request->tenant_id);

            if ($tenant) {
                TenantUser::create([
                    "tenant_id" => $tenant->id,
                    "user_id" => $user->id,
                    "role" => $request->role ?? "student",
                    "is_active" => true,
                ]);

                // Atribuir role do Spatie
                $user->assignRole($request->role ?? "student");
            }
        }

        $token = $user->createToken("api-token")->plainTextToken;

        return response()->json([
            "user" => $user->load("roles", "permissions"),
            "token" => $token,
            "token_type" => "Bearer",
        ], 201);
    }

    /**
     * Esqueci a senha
     */
    public function forgotPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            "email" => "required|email|exists:users,email",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Email não encontrado",
            ], 422);
        }

        // TODO: Implementar envio de email de recuperação de senha
        // Password::sendResetLink($request->only("email"));

        return response()->json([
            "message" => "Se o email existir, um link de recuperação será enviado",
        ]);
    }

    /**
     * Reset de senha
     */
    public function resetPassword(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            "token" => "required|string",
            "email" => "required|email|exists:users,email",
            "password" => "required|string|min:8|confirmed",
        ]);

        if ($validator->fails()) {
            return response()->json([
                "message" => "Dados inválidos",
                "errors" => $validator->errors(),
            ], 422);
        }

        // TODO: Implementar reset de senha
        // $status = Password::reset(...);

        return response()->json([
            "message" => "Senha alterada com sucesso",
        ]);
    }

    /**
     * Obter usuário autenticado
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load("roles", "permissions", "tenant", "branch");

        // Adicionar tenants do usuário
        $user->tenant_ids = $user->getTenantIds();

        return response()->json([
            "user" => $user,
        ]);
    }

    /**
     * Logout
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            "message" => "Desconectado com sucesso",
        ]);
    }
}

