<?php

namespace App\Modules\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Domain extends Model
{
    protected $primaryKey = "domain";

    protected $keyType = "string";

    public $incrementing = false;

    protected $fillable = ["domain", "tenant_id"];

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }
}
