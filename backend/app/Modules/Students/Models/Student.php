<?php

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "user_id",
        "student_number",
        "enrollment_number",
        "education_level_id",
        "branch_id",
        "class_group_id",
        "academic_year_id",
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

    // Os dados pessoais acima vêm sempre do utilizador associado.
    protected $with = ["user"];

    protected $appends = ["name", "email", "phone", "birth_date", "gender", "document_type", "document_number", "address", "avatar"];

    protected $casts = [
        "entry_date" => DateOnly::class,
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
        return $this->hasMany(\App\Modules\Academic\Models\AcademicEnrollment::class);
    }

    public function classGroup(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Academic\Models\ClassGroup::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\AcademicYear::class);
    }

    public function currentEnrollment(): ?\App\Modules\Academic\Models\AcademicEnrollment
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
        return $this->currentEnrollment()?->classGroup;
    }

    // Dados pessoais vindos do utilizador, expostos diretamente no aluno.
    public function getNameAttribute(): ?string
    {
        return $this->user?->name;
    }

    public function getEmailAttribute(): ?string
    {
        return $this->user?->email;
    }

    public function getPhoneAttribute(): ?string
    {
        return $this->user?->phone;
    }

    public function getGenderAttribute(): ?string
    {
        return $this->user?->gender;
    }

    public function getDocumentTypeAttribute(): ?string
    {
        return $this->user?->document_type;
    }

    public function getDocumentNumberAttribute(): ?string
    {
        return $this->user?->document_number;
    }

    public function getAddressAttribute(): ?string
    {
        return $this->user?->address;
    }

    public function getAvatarAttribute(): ?string
    {
        return $this->user?->avatar;
    }

    public function getBirthDateAttribute(): ?string
    {
        return $this->user?->birth_date?->format("Y-m-d");
    }
}
