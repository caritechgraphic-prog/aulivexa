<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "name",
        "slug",
        "code",
        "description",
        "credits",
        "hours_per_week",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "credits" => "integer",
        "hours_per_week" => "integer",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function curriculumItems()
    {
        return $this->hasMany(CurriculumItem::class);
    }

    public function courseOfferings()
    {
        return $this->hasMany(CourseOffering::class);
    }

    public function teachingAssignments()
    {
        return $this->hasMany(TeachingAssignment::class);
    }
}

