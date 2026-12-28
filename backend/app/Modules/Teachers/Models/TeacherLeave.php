<?php

namespace App\Modules\Teachers\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use App\Modules\Core\Casts\DateOnly;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeacherLeave extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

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
        "start_date" => DateOnly::class,
        "end_date" => DateOnly::class,
        "days_count" => "integer",
        "approved_at" => "datetime",
        "settings" => "array",
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "approved_by");
    }
}

