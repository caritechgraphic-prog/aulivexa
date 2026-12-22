 <?php
 
 namespace App\Modules\Core\Models;
 
 use Illuminate\Database\Eloquent\Factories\HasFactory;
 use Illuminate\Database\Eloquent\Model;
 use Illuminate\Database\Eloquent\Relations\BelongsToMany;
 
 class Role extends Model
 {
     use HasFactory;
 
     protected $fillable = [
         "id",
         "name",
         "guard_name",
         "description",
         "is_global",
     ];
 
     protected $casts = [
         "is_global" => "boolean",
     ];
 
     public function permissions(): BelongsToMany
     {
         return $this->belongsToMany(Permission::class, "role_permissions");
     }
 
     public function users(): BelongsToMany
     {
         return $this->belongsToMany(\App\Models\User::class, "user_roles")
             ->withPivot("tenant_id")
             ->withTimestamps();
     }
 
     public function isGlobal(): bool
     {
         return $this->is_global;
     }
 }
