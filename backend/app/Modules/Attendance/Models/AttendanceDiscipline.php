<?php

namespace App\Modules\Attendance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDiscipline extends Model
{
    use HasFactory;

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
        "date" => "date",
        "action_date" => "date",
        "resolved_at" => "datetime",
        "witnesses" => "array",
        "settings" => "array",
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "student_id");
    }

    public function reportedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "reported_by");
    }

    public function resolvedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "resolved_by");
    }
}

