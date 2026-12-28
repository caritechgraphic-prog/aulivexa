<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AcademicProgram extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "education_level_id",
        "name",
        "slug",
        "description",
        "duration_years",
        "total_credits",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "duration_years" => "integer",
        "total_credits" => "integer",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function educationLevel()
    {
        return $this->belongsTo(EducationLevel::class);
    }

    public function versions()
    {
        return $this->hasMany(ProgramVersion::class);
    }

    public function courseOfferings()
    {
        return $this->hasMany(CourseOffering::class);
    }
}

