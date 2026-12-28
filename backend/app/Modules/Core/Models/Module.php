<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Module extends Model
{
    use HasFactory, HasUuids;

    protected $fillable = [
        "name",
        "display_name",
        "description",
        "is_core",
        "is_active",
        "dependencies",
        "sort_order",
    ];

    protected $casts = [
        "is_core" => "boolean",
        "is_active" => "boolean",
        "dependencies" => "array",
    ];

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(Tenant::class, "tenant_modules")
            ->withPivot("is_active", "settings", "activated_at")
            ->withTimestamps();
    }

    public function isCore(): bool
    {
        return $this->is_core;
    }

    public function isActive(): bool
    {
        return $this->is_active;
    }
}
