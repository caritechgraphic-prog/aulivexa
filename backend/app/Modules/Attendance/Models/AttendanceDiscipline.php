<?php

namespace App\Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDiscipline extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "student_id",
        "reported_by",
        "date",
        "type", // warning, detention, suspension, expulsion, other
        "severity", // low, medium, high, critical
        "description",
        "location",
        "witnesses",
        "action_taken",
        "action_date",
        "resolved_by",
        "resolved_at",
        "notes",
        "settings",
    ];

    protected $casts = [
        "date" => DateOnly::class,
        "action_date" => DateOnly::class,
        "resolved_at" => "datetime",
        "witnesses" => "array",
        "settings" => "array",
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Students\Models\Student::class, "student_id");
    }

    public function reportedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "reported_by");
    }

    public function resolvedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "resolved_by");
    }
}

