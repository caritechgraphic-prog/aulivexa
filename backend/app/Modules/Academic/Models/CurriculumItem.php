<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CurriculumItem extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "program_version_id",
        "subject_id",
        "name",
        "description",
        "credits",
        "hours_per_week",
        "semester",
        "year",
        "is_mandatory",
        "prerequisites",
        "order",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "credits" => "integer",
        "hours_per_week" => "integer",
        "semester" => "integer",
        "year" => "integer",
        "is_mandatory" => "boolean",
        "prerequisites" => "array",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function programVersion()
    {
        return $this->belongsTo(ProgramVersion::class);
    }

    public function subject()
    {
        return $this->belongsTo(Subject::class);
    }
}

