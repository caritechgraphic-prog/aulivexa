 <?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 
 return new class extends Migration
 {
     public function up(): void
     {
         Schema::create("role_permissions", function (Blueprint $table) {
             $table->uuid("id")->primary();
             $table->uuid("role_id");
             $table->foreign("role_id")->references("id")->on("roles")->onDelete("cascade");
             $table->uuid("permission_id");
             $table->foreign("permission_id")->references("id")->on("permissions")->onDelete("cascade");
             $table->timestamps();
 
             $table->unique(["role_id", "permission_id"]);
         });
     }
 
     public function down(): void
     {
         Schema::dropIfExists("role_permissions");
     }
 };
