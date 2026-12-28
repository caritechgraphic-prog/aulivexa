<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Grade extends Model
{
    use HasFactory, HasUuids, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "academic_enrollment_id",
        "assessment_id",
        "academic_period_id",
        "score",
        "letter_grade",
        "status", // draft, published, reviewed, appealed
        "graded_by",
        "graded_at",
        "feedback",
        "is_final",
        "settings",
    ];

    protected $casts = [
        "score" => "float",
        "graded_at" => "datetime",
        "is_final" => "boolean",
        "settings" => "array",
    ];

    public function academicEnrollment(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\AcademicEnrollment::class);
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\AcademicPeriod::class);
    }

    public function gradedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "graded_by");
    }

    public function criterionGrades(): HasMany
    {
        return $this->hasMany(CriterionGrade::class);
    }
}

