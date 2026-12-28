<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Permission as SpatiePermission;

class Permission extends SpatiePermission
{
    use HasUuids;

    protected $fillable = [
        "name",
        "guard_name",
        "description",
        "module",
    ];

    public function scopeForModule($query, string $module)
    {
        return $query->where("module", $module);
    }
}
