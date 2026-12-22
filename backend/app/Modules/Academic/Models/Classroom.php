<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Classroom extends Model
{
    use HasFactory;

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
        return $this->hasMany(Timetable::class);
    }
}

