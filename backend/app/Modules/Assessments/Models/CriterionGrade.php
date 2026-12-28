<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CriterionGrade extends Model
{
    use HasFactory, HasUuids, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "criterion_id",
        "grade_id",
        "score",
        "feedback",
    ];

    protected $casts = [
        "score" => "float",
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

