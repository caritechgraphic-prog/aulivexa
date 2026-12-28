<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ProgramVersion extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "academic_program_id",
        "name",
        "version",
        "description",
        "start_year",
        "end_year",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "start_year" => "integer",
        "end_year" => "integer",
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function academicProgram()
    {
        return $this->belongsTo(AcademicProgram::class);
    }

    public function curriculumItems()
    {
        return $this->hasMany(CurriculumItem::class);
    }
}

