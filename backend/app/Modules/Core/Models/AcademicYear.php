<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "branch_id",
        "name",
        "slug",
        "start_date",
        "end_date",
        "is_current",
        "settings",
        "status",
    ];

    protected $casts = [
        "start_date" => DateOnly::class,
        "end_date" => DateOnly::class,
        "is_current" => "boolean",
        "settings" => "array",
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function classGroups()
    {
        return $this->hasMany(\App\Modules\Academic\Models\ClassGroup::class);
    }

    public function enrollments()
    {
        return $this->hasMany(\App\Modules\Academic\Models\AcademicEnrollment::class);
    }

    public function isActive(): bool
    {
        return $this->status === "active" && $this->start_date->isPast() && $this->end_date->isFuture();
    }
}

