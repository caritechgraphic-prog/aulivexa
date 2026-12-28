<?php

namespace App\Modules\Students\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Guardian extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "student_id",
        "user_id", // opcional - se o responsável também for usuário do sistema
        "name",
        "email",
        "phone",
        "mobile",
        "document_type", // CPF, BI, Passport
        "document_number",
        "relationship", // father, mother, guardian, other
        "is_primary", // responsável principal
        "is_financial_responsible", // responsável financeiro
        "receives_notifications",
        "address",
        "profession",
        "workplace",
        "work_phone",
        "notes",
        "settings",
    ];

    protected $casts = [
        "is_primary" => "boolean",
        "is_financial_responsible" => "boolean",
        "receives_notifications" => "boolean",
        "settings" => "array",
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Tenant::class);
    }
}

