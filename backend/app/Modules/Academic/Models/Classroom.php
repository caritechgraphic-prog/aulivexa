<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "branch_id",
        "name",
        "code",
        "capacity",
        "type",
        "floor",
        "building",
        "equipment",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "capacity" => "integer",
        "equipment" => "array",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function branch()
    {
        return $this->belongsTo(\App\Modules\Core\Models\Branch::class);
    }

    public function classGroups()
    {
        return $this->hasMany(ClassGroup::class, "room_id");
    }

    public function timetables()
    {
        return $this->hasMany(\App\Modules\Timetables\Models\Timetable::class);
    }
}

