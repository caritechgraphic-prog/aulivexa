 <?php
 
 namespace App\Modules\Core\Models;
 
 use Illuminate\Database\Eloquent\Factories\HasFactory;
 use Illuminate\Database\Eloquent\Model;
 use Illuminate\Database\Eloquent\Relations\BelongsToMany;
 use Illuminate\Database\Eloquent\Relations\HasMany;
 use Stancl\Tenancy\Contracts\TenantWithDatabase;
 use Stancl\Tenancy\Database\Concerns\HasDatabase;
 use Stancl\Tenancy\Database\Concerns\HasDomains;
 
 class Tenant extends Model implements TenantWithDatabase
 {
     use HasFactory, HasDatabase, HasDomains;
 
     protected $fillable = [
         "id",
         "name",
         "slug",
         "email",
         "phone",
         "address",
         "logo",
         "settings",
         "status",
         "trial_ends_at",
         "subscription_id",
     ];
 
     protected $casts = [
         "settings" => "array",
         "trial_ends_at" => "datetime",
         "subscription_id" => "string",
     ];
 
     public static function getCustomColumns(): array
     {
         return [
             "id",
             "name",
             "slug",
             "email",
             "phone",
             "address",
             "logo",
             "settings",
             "status",
             "trial_ends_at",
             "subscription_id",
         ];
     }
 
     public function users(): HasMany
     {
         return $this->hasMany(TenantUser::class);
     }
 
     public function branches(): HasMany
     {
         return $this->hasMany(Branch::class);
     }
 
     public function academicYears(): HasMany
     {
         return $this->hasMany(AcademicYear::class);
     }
 
     public function isActive(): bool
     {
         return $this->status === "active";
     }
 
     public function isSuspended(): bool
     {
         return $this->status === "suspended";
     }
 
     public function isTrial(): bool
     {
         return $this->trial_ends_at && $this->trial_ends_at->isFuture();
     }
 
     public function modules(): BelongsToMany
     {
         return $this->belongsToMany(Module::class, "tenant_modules")
             ->withPivot("is_active", "settings", "activated_at")
             ->withTimestamps();
     }
 
     public function activeModules(): BelongsToMany
     {
         return $this->modules()->wherePivot("is_active", true);
     }
 
     public function auditLogs(): HasMany
     {
         return $this->hasMany(AuditLog::class);
     }
 
     public function settings(): HasMany
     {
         return $this->hasMany(\App\Modules\Institutions\Models\TenantSetting::class);
     }
 
     public function hasModule(string $moduleName): bool
     {
         return $this->modules()->where("name", $moduleName)->wherePivot("is_active", true)->exists();
     }
 }
