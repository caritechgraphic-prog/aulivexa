<?php

namespace App\Modules\Authentication\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            "email" => "required|email",
            "password" => "required|string",
            "remember" => "sometimes|boolean",
        ]);
        $user = User::where("email", $data["email"])->first();

        if (!$user || !Hash::check($data["password"], $user->password)) {
            return response()->json(["message" => "Credenciais inválidas"], 401);
        }

        if (!$user->is_active) {
            return response()->json(["message" => "Conta desativada"], 403);
        }

        $tenant = $user->getCurrentTenant();

        if (!$user->isSuperAdmin() && ($error = $this->tenantError($user, $tenant))) {
            return response()->json(["message" => $error], 403);
        }

        $expiresAt = ($data["remember"] ?? false) ? now()->addDays(30) : now()->addHours(12);
        $user->update(["last_login_at" => now()]);

        return response()->json([
            "user" => $user->toSessionArray(),
            "token" => $user->createToken("api-token", ["*"], $expiresAt)->plainTextToken,
            "token_type" => "Bearer",
            "tenant" => $tenant?->only(["id", "name", "slug"]),
        ]);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $data = $request->validate(["email" => "required|email"]);
        Password::sendResetLink([...$data, "is_active" => true]);

        // A resposta é sempre igual para não revelar que emails existem.
        return response()->json(["message" => "Se o email existir, um link de recuperação será enviado"]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            "token" => "required|string",
            "email" => "required|email",
            "password" => "required|string|min:8|confirmed",
        ]);
        $status = Password::reset($data, function (User $user, string $password) {
            $user->update(["password" => $password]);
            $user->tokens()->delete();
        });

        return $status === Password::PASSWORD_RESET
            ? response()->json(["message" => "Senha alterada com sucesso"])
            : response()->json(["message" => "O link é inválido ou expirou. Peça um novo."], 422);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            "current_password" => "required|string",
            "password" => "required|string|min:8|confirmed",
        ]);
        $user = $request->user();

        if (!Hash::check($data["current_password"], $user->password)) {
            return response()->json([
                "message" => "Senha atual incorreta",
                "errors" => ["current_password" => ["Senha atual incorreta"]],
            ], 422);
        }

        $user->update(["password" => $data["password"]]);
        $user->tokens()->whereKeyNot($user->currentAccessToken()->id ?? 0)->delete();

        return response()->json(["message" => "Senha alterada com sucesso"]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(["user" => $request->user()->toSessionArray()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(["message" => "Desconectado com sucesso"]);
    }

    private function tenantError(User $user, ?Tenant $tenant): ?string
    {
        if (!$tenant || !$user->hasTenantAccess($tenant->id)) {
            return "Usuário não associado a nenhuma instituição ativa";
        }

        // O administrador entra mesmo assim, para poder regularizar a assinatura.
        return $tenant->allowsAccess() || $user->hasRole("admin")
            ? null
            : "A instituição está suspensa ou cancelada";
    }
}
