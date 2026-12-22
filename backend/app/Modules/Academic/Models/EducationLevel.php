<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EducationLevel extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "name",
        "slug",
        "description",
        "order",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function programs()
    {
        return $this->hasMany(AcademicProgram::class);
    }

    public function classGroups()
    {
        return $this->hasMany(ClassGroup::class);
    }
}

