<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "name",
        "description",
        "min_score",
        "max_score",
        "letter_grade",
        "grade_point",
        "color",
        "is_default",
        "settings",
    ];

    protected $casts = [
        "min_score" => "float",
        "max_score" => "float",
        "grade_point" => "float",
        "is_default" => "boolean",
        "settings" => "array",
    ];
}

