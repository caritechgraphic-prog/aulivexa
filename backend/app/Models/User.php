<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Casts\DateOnly;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Students\Models\Student;
use App\Modules\Teachers\Models\Teacher;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Support\ModuleAccess;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, HasUuids, SoftDeletes, ReleasesUniqueFields;

    protected $fillable = [
        "name",
        "email",
        "password",
        "phone",
        "avatar",
        "birth_date",
        "gender",
        "document_type",
        "document_number",
        "address",
        "emergency_contact",
        "emergency_phone",
        "is_active",
        "tenant_id",
        "branch_id",
        "last_login_at",
        "settings",
    ];

    protected $hidden = [
        "password",
        "remember_token",
    ];

    protected $casts = [
        "email_verified_at" => "datetime",
        "birth_date" => DateOnly::class,
        "is_active" => "boolean",
        "last_login_at" => "datetime",
        "settings" => "array",
        "password" => "hashed",
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function tenantUsers()
    {
        return $this->hasMany(\App\Modules\Core\Models\TenantUser::class);
    }

    public function student()
    {
        return $this->hasOne(Student::class);
    }

    public function teacher()
    {
        return $this->hasOne(Teacher::class);
    }

    public function getTenantIds(): array
    {
        return $this->tenantUsers()->pluck("tenant_id")->toArray();
    }

    public function hasTenantAccess(string $tenantId): bool
    {
        if ($this->hasRole("super-admin")) {
            return true;
        }

        return $this->tenantUsers()
            ->where("tenant_id", $tenantId)
            ->where("is_active", true)
            ->exists();
    }

    /**
     * Representação enviada ao frontend: papéis e permissões como listas de nomes.
     */
    public function toSessionArray(): array
    {
        $this->loadMissing("roles.permissions", "permissions", "branch:id,name,slug");
        $tenant = $this->getCurrentTenant();

        return [
            ...$this->only(["id", "name", "email", "phone", "avatar", "is_active", "tenant_id", "branch_id"]),
            "roles" => $this->getRoleNames()->values()->all(),
            "permissions" => $this->getAllPermissions()->pluck("name")->values()->all(),
            "tenant" => $tenant?->only(["id", "name", "slug", "logo", "status"]),
            "disabled_modules" => $this->isSuperAdmin() ? [] : ModuleAccess::disabled($tenant?->id),
            "branch" => $this->branch,
            "tenant_ids" => $this->getTenantIds(),
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole("super-admin");
    }

    public function getCurrentTenant(): ?Tenant
    {
        if ($this->tenant_id) {
            return $this->tenant;
        }

        return $this->tenantUsers()->where("is_active", true)->first()?->tenant;
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Modules\Authentication\Notifications\ResetPasswordNotification($token));
    }
}
