<?php
 
namespace App\Modules\Core\Models;
 
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use App\Modules\Core\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
 
class AuditLog extends Model
{
    use HasFactory, HasUuids, BelongsToTenant;
 
    protected $table = "audit_logs";
 
    protected $fillable = [
        "id",
        "tenant_id",
        "user_id",
        "event",
        "auditable_type",
        "auditable_id",
        "old_values",
        "new_values",
        "properties",
        "ip_address",
        "user_agent",
    ];
 
    protected $casts = [
        "old_values" => "array",
        "new_values" => "array",
        "properties" => "array",
    ];
 
    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
 
    public function user(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class);
    }
 
    public function auditable()
    {
        return $this->morphTo();
    }
}
