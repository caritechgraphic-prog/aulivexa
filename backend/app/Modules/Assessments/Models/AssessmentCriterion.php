<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentCriterion extends Model
{
    use HasFactory, HasUuids, SoftDeletes, BelongsToTenant;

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
        "max_score" => "float",
        "weight" => "float",
        "settings" => "array",
    ];

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    public function criterionGrades(): HasMany
    {
        return $this->hasMany(CriterionGrade::class, "criterion_id");
    }
}

