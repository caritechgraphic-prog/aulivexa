<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class Subject extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "education_level_id",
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

    public function educationLevel()
    {
        return $this->belongsTo(EducationLevel::class);
    }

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
        return $this->hasManyThrough(TeachingAssignment::class, CourseOffering::class);
    }
}

