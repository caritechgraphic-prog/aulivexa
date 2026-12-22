<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AcademicYear extends Model
{
    use HasFactory;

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
        "start_date" => "date",
        "end_date" => "date",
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
        return $this->hasMany(ClassGroup::class);
    }

    public function enrollments()
    {
        return $this->hasMany(AcademicEnrollment::class);
    }

    public function isActive(): bool
    {
        return $this->status === "active" && $this->start_date->isPast() && $this->end_date->isFuture();
    }
}

