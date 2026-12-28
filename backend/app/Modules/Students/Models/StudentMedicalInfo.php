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

class StudentMedicalInfo extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "student_id",
        "blood_type",
        "health_insurance",
        "health_insurance_number",
        "allergies",
        "medications",
        "chronic_conditions",
        "disabilities",
        "special_needs_details",
        "emergency_contact_name",
        "emergency_contact_phone",
        "emergency_contact_relationship",
        "doctor_name",
        "doctor_phone",
        "clinic_hospital",
        "vaccination_status",
        "last_checkup",
        "notes",
        "settings",
    ];

    protected $casts = [
        "allergies" => "array",
        "medications" => "array",
        "chronic_conditions" => "array",
        "disabilities" => "array",
        "vaccination_status" => "boolean",
        "last_checkup" => DateOnly::class,
        "settings" => "array",
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}

