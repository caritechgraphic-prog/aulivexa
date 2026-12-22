<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CriterionGrade extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "criterion_id",
        "grade_id",
        "score",
        "feedback",
    ];

    protected $casts = [
        "score" => "decimal:2",
    ];

    public function criterion(): BelongsTo
    {
        return $this->belongsTo(AssessmentCriterion::class);
    }

    public function grade(): BelongsTo
    {
        return $this->belongsTo(Grade::class);
    }
}

