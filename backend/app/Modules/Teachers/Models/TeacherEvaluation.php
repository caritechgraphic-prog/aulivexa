<?php

namespace App\Modules\Teachers\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherEvaluation extends Model
{
    use HasFactory;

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
        "evaluation_date" => "date",
        "criteria" => "array",
        "overall_score" => "decimal:2",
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

