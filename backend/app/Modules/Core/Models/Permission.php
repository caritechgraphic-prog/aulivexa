 <?php
 
 namespace App\Modules\Core\Models;
 
 use Illuminate\Database\Eloquent\Factories\HasFactory;
 use Illuminate\Database\Eloquent\Model;
 use Illuminate\Database\Eloquent\Relations\BelongsToMany;
 
 class Permission extends Model
 {
     use HasFactory;
 
     protected $fillable = [
         "id",
         "name",
         "guard_name",
         "description",
         "module",
     ];
 
     public function roles(): BelongsToMany
     {
         return $this->belongsToMany(Role::class, "role_permissions");
     }
 
     public function scopeForModule($query, string $module)
     {
         return $query->where("module", $module);
     }
 }
