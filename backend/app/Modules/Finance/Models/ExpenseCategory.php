<?php

namespace App\Modules\Finance\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Modules\Core\Concerns\ReleasesUniqueFields;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExpenseCategory extends Model
{
    use HasFactory, HasUuids, SoftDeletes, ReleasesUniqueFields, BelongsToTenant;

    protected $fillable = [
        "tenant_id",
        "name",
        "slug",
        "description",
        "color",
        "icon",
        "parent_id",
        "is_active",
        "settings",
    ];

    protected $casts = [
        "is_active" => "boolean",
        "settings" => "array",
    ];

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, "category_id");
    }

    public function children(): HasMany
    {
        return $this->hasMany(ExpenseCategory::class, "parent_id");
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, "parent_id");
    }
}
