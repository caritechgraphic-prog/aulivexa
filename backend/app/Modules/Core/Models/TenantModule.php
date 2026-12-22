 <?php
 
 namespace App\Modules\Core\Models;
 
 use Illuminate\Database\Eloquent\Factories\HasFactory;
 use Illuminate\Database\Eloquent\Relations\Pivot;
 
 class TenantModule extends Pivot
 {
     use HasFactory;
 
     protected $table = "tenant_modules";
 
     protected $fillable = [
         "id",
         "tenant_id",
         "module_id",
         "is_active",
         "settings",
         "activated_at",
     ];
 
     protected $casts = [
         "is_active" => "boolean",
         "settings" => "array",
         "activated_at" => "datetime",
     ];
 
     public $incrementing = true;
     protected $keyType = "string";
 }
