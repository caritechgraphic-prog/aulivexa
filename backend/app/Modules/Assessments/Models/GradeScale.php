<?php

namespace App\Modules\Assessments\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GradeScale extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "name",
        "description",
        "min_score",
        "max_score",
        "letter_grade",
        "grade_point",
        "description",
        "color",
        "is_default",
        "settings",
    ];

    protected $casts = [
        "min_score" => "decimal:2",
        "max_score" => "decimal:2",
        "grade_point" => "decimal:2",
        "is_default" => "boolean",
        "settings" => "array",
    ];
}

