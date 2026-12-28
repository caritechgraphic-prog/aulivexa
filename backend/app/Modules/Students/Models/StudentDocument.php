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

class StudentDocument extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "student_id",
        "type", // birth_certificate, id_card, passport, photo, medical, transfer, other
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

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function verifiedByUser(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, "verified_by");
    }
}

