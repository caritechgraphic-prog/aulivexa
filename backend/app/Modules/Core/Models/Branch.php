<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Branch extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "name",
        "slug",
        "email",
        "phone",
        "address",
        "is_main",
        "settings",
        "status",
    ];

    protected $casts = [
        "settings" => "array",
        "is_main" => "boolean",
    ];

    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function users()
    {
        return $this->hasMany(TenantUser::class);
    }

    public function classrooms()
    {
        return $this->hasMany(Classroom::class);
    }

    public function academicYears()
    {
        return $this->hasMany(AcademicYear::class);
    }
}

