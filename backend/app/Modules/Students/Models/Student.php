<?php

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "user_id",
        "student_number",
        "enrollment_number",
        "education_level_id",
        "branch_id",
        "entry_date",
        "entry_type", // new, transfer, reentry
        "previous_school",
        "status", // active, inactive, graduated, transferred, dropped
        "blood_type",
        "health_insurance",
        "health_insurance_number",
        "allergies",
        "medications",
        "special_needs",
        "notes",
        "settings",
    ];

    protected $casts = [
        "entry_date" => "date",
        "allergies" => "array",
        "medications" => "array",
        "special_needs" => "boolean",
        "settings" => "array",
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Branch::class);
    }

    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\EducationLevel::class);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(Guardian::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(StudentDocument::class);
    }

    public function medicalInfo(): HasOne
    {
        return $this->hasOne(StudentMedicalInfo::class);
    }

    public function academicHistory(): HasMany
    {
        return $this->hasMany(StudentAcademicHistory::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(\App\Modules\Academic\Models\AcademicEnrollment::class, "student_id");
    }

    public function currentEnrollment()
    {
        return $this->enrollments()
            ->where("status", "active")
            ->whereHas("academicYear", function ($q) {
                $q->where("is_current", true);
            })
            ->first();
    }

    public function getCurrentClassGroup()
    {
        return $this->currentEnrollment?->classGroup;
    }
}

