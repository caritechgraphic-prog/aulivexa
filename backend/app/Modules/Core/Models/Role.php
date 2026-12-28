<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole
{
    use HasUuids;

    protected $fillable = [
        "name",
        "guard_name",
        "description",
        "is_global",
    ];

    protected $casts = [
        "is_global" => "boolean",
    ];

    public function isGlobal(): bool
    {
        return (bool) $this->is_global;
    }
}
