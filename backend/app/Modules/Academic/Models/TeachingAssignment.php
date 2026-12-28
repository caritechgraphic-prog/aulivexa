<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;

class TeachingAssignment extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "course_offering_id",
        "teacher_id",
        "role", // main, assistant, substitute
        "start_date",
        "end_date",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "start_date" => DateOnly::class,
        "end_date" => DateOnly::class,
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function courseOffering()
    {
        return $this->belongsTo(CourseOffering::class);
    }

    public function teacher()
    {
        return $this->belongsTo(\App\Models\User::class, "teacher_id");
    }
}

