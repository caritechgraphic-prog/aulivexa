<?php

namespace App\Modules\Users\Services;

use App\Models\User;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\TenantUser;
use App\Modules\Core\Support\TenantContext;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * Criação e remoção de contas, garantindo que o utilizador fica sempre
 * associado à instituição e com o papel correto (sem isso não consegue entrar).
 */
class UserAccountService
{
    private const PROFILE = [
        "name", "email", "phone", "birth_date", "gender",
        "document_type", "document_number", "address",
    ];

    public function create(array $data, string $role, ?string $tenantId = null): User
    {
        $tenantId ??= TenantContext::id();
        $branchId = $data["branch_id"] ?? $this->mainBranchId($tenantId);

        $user = User::create([
            ...Arr::only($data, self::PROFILE),
            // Sem senha indicada, a conta usa uma aleatória e o utilizador
            // define a sua em "Esqueceu a senha?".
            "password" => $data["password"] ?? Str::password(32),
            "is_active" => $data["is_active"] ?? true,
            "tenant_id" => $tenantId,
            "branch_id" => $branchId,
        ]);

        if ($tenantId) {
            TenantUser::create([
                "tenant_id" => $tenantId,
                "user_id" => $user->id,
                "branch_id" => $branchId,
                "role" => $role,
                "is_active" => true,
            ]);
        }

        $user->assignRole($role);

        return $user;
    }

    public function updateProfile(User $user, array $data): void
    {
        $user->update(Arr::only($data, self::PROFILE));
    }

    public function changeRole(User $user, string $role): void
    {
        $user->syncRoles([$role]);
        TenantUser::where("user_id", $user->id)->update(["role" => $role]);
    }

    public function delete(User $user): void
    {
        $user->tokens()->delete();
        TenantUser::where("user_id", $user->id)->delete();
        $user->delete();
    }

    private function mainBranchId(?string $tenantId): ?string
    {
        return $tenantId === null ? null : Branch::where("tenant_id", $tenantId)
            ->orderByDesc("is_main")
            ->value("id");
    }
}
