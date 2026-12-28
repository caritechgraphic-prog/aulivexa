<?php

namespace App\Modules\Teachers\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherEvaluation extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "teacher_id",
        "evaluator_id",
        "academic_year_id",
        "period", // monthly, quarterly, semester, annual
        "evaluation_date",
        "criteria", // JSON with scores for each criterion
        "overall_score",
        "strengths",
        "areas_for_improvement",
        "goals",
        "status", // draft, completed, reviewed
        "settings",
    ];

    protected $casts = [
        "evaluation_date" => DateOnly::class,
        "criteria" => "array",
        "overall_score" => "float",
        "settings" => "array",
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function evaluator(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "evaluator_id");
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }
}

