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

class TeacherDocument extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "teacher_id",
        "type", // contract, degree, certification, id_card, medical, other
        "name",
        "file_path",
        "file_name",
        "mime_type",
        "file_size",
        "issued_by",
        "issued_at",
        "expires_at",
        "is_verified",
        "verified_by",
        "verified_at",
        "notes",
        "settings",
    ];

    protected $casts = [
        "issued_at" => DateOnly::class,
        "expires_at" => DateOnly::class,
        "is_verified" => "boolean",
        "verified_at" => "datetime",
        "settings" => "array",
    ];

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Teacher::class);
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "verified_by");
    }
}

