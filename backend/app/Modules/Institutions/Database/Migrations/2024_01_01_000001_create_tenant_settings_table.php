 <?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 
 return new class extends Migration
 {
     public function up(): void
     {
         Schema::create("tenant_settings", function (Blueprint $table) {
             $table->uuid("id")->primary();
             $table->uuid("tenant_id");
             $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
             $table->string("key");
             $table->json("value")->nullable();
             $table->string("group")->default("general"); // general, academic, financial, communication
             $table->string("type")->default("string"); // string, integer, boolean, json, array
             $table->string("description")->nullable();
             $table->boolean("is_public")->default(false); // Can be read by non-admins
             $table->timestamps();
 
             $table->unique(["tenant_id", "key"]);
             $table->index(["tenant_id", "group"]);
         });
     }
 
     public function down(): void
     {
         Schema::dropIfExists("tenant_settings");
     }
 };
