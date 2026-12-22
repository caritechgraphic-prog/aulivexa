<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;
use App\Modules\Core\Models\Tenant;
use App\Modules\Core\Models\Branch;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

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
        "birth_date" => "date",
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
}

