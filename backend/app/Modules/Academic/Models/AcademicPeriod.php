<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;

class AcademicPeriod extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "academic_year_id",
        "name",
        "slug",
        "type", // semester, trimester, quarter, bimester
        "start_date",
        "end_date",
        "is_current",
        "is_grading_period",
        "settings",
    ];

    protected $casts = [
        "start_date" => DateOnly::class,
        "end_date" => DateOnly::class,
        "is_current" => "boolean",
        "is_grading_period" => "boolean",
        "settings" => "array",
    ];

    public function academicYear()
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function assessments()
    {
        return $this->hasMany(\App\Modules\Assessments\Models\Assessment::class);
    }

    public function grades()
    {
        return $this->hasMany(\App\Modules\Assessments\Models\Grade::class);
    }
}

