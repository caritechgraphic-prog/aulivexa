<?php
 
namespace App\Modules\Institutions\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
 
class TenantSetting extends Model
{
    use HasFactory, HasUuids, BelongsToTenant;
 
    protected $fillable = [
        "id",
        "tenant_id",
        "key",
        "value",
        "group",
        "type",
        "description",
        "is_public",
    ];
 
    protected $casts = [
        "value" => "array",
        "is_public" => "boolean",
    ];
 
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(\App\Modules\Core\Models\Tenant::class);
    } }
