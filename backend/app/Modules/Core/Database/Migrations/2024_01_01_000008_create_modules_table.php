 <?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 
 return new class extends Migration
 {
     public function up(): void
     {
         Schema::create("modules", function (Blueprint $table) {
             $table->uuid("id")->primary();
             $table->string("name")->unique(); // Internal name like "finance", "academic"
             $table->string("display_name"); // Human readable name
             $table->string("description")->nullable();
             $table->boolean("is_core")->default(false); // Core modules cannot be disabled
             $table->boolean("is_active")->default(true);
             $table->json("dependencies")->nullable(); // Other modules this depends on
             $table->integer("sort_order")->default(0);
             $table->timestamps();
         });
     }
 
     public function down(): void
     {
         Schema::dropIfExists("modules");
     }
 };
