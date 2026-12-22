<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentCriterion extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "assessment_id",
        "name",
        "description",
        "max_score",
        "weight",
        "order",
        "settings",
    ];

    protected $casts = [
        "max_score" => "decimal:2",
        "weight" => "decimal:2",
        "settings" => "array",
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function criterionGrades(): HasMany
    {
        return $this->hasMany(CriterionGrade::class);
    }
}

