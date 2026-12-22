 <?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 
 return new class extends Migration
 {
     public function up(): void
     {
         Schema::create("tenant_modules", function (Blueprint $table) {
             $table->uuid("id")->primary();
             $table->uuid("tenant_id");
             $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
             $table->uuid("module_id");
             $table->foreign("module_id")->references("id")->on("modules")->onDelete("cascade");
             $table->boolean("is_active")->default(true);
             $table->json("settings")->nullable(); // Module-specific settings for this tenant
             $table->timestamp("activated_at")->nullable();
             $table->timestamps();
 
             $table->unique(["tenant_id", "module_id"]);
         });
     }
 
     public function down(): void
     {
         Schema::dropIfExists("tenant_modules");
     }
 };
