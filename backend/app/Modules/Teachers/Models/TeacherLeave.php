<?php

namespace App\Modules\Teachers\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherLeave extends Model
{
    use HasFactory;

    protected $fillable = [
        "tenant_id",
        "teacher_id",
        "type", // sick, vacation, maternity, paternity, study, unpaid, other
        "start_date",
        "end_date",
        "days_count",
        "reason",
        "document_path",
        "status", // pending, approved, rejected, cancelled
        "approved_by",
        "approved_at",
        "notes",
        "settings",
    ];

    protected $casts = [
        "start_date" => "date",
        "end_date" => "date",
        "days_count" => "integer",
        "approved_at" => "datetime",
        "settings" => "array",
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "approved_by");
    }
}

