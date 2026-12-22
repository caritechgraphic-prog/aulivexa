<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assessment extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "academic_year_id",
        "academic_period_id",
        "course_offering_id",
        "name",
        "type", // test, exam, assignment, project, presentation, participation, other
        "description",
        "max_score",
        "weight", // peso na média final (0-100)
        "date",
        "start_time",
        "end_time",
        "location",
        "is_published",
        "published_at",
        "settings",
    ];

    protected $casts = [
        "date" => "date",
        "start_time" => "datetime:H:i",
        "end_time" => "datetime:H:i",
        "max_score" => "decimal:2",
        "weight" => "decimal:2",
        "is_published" => "boolean",
        "published_at" => "datetime",
        "settings" => "array",
    ];

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\AcademicPeriod::class);
    }

    public function courseOffering(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\CourseOffering::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function criteria(): HasMany
    {
        return $this->hasMany(AssessmentCriterion::class);
    }
}

