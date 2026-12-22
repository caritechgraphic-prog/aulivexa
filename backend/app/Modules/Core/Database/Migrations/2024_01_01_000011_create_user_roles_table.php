 <?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 
 return new class extends Migration
 {
     public function up(): void
     {
         Schema::create("user_roles", function (Blueprint $table) {
             $table->uuid("id")->primary();
             $table->uuid("user_id");
             $table->foreign("user_id")->references("id")->on("users")->onDelete("cascade");
             $table->uuid("role_id");
             $table->foreign("role_id")->references("id")->on("roles")->onDelete("cascade");
             $table->uuid("tenant_id")->nullable(); // Role scoped to tenant
             $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
             $table->timestamps();
 
             $table->unique(["user_id", "role_id", "tenant_id"]);
         });
     }
 
     public function down(): void
     {
         Schema::dropIfExists("user_roles");
     }
 };
