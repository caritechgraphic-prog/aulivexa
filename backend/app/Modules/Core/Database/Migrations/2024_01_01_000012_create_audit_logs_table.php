 <?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 
 return new class extends Migration
 {
     public function up(): void
     {
         Schema::create("audit_logs", function (Blueprint $table) {
             $table->uuid("id")->primary();
             $table->uuid("tenant_id")->nullable(); // Nullable for global actions
             $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
             $table->uuid("user_id")->nullable();
             $table->foreign("user_id")->references("id")->on("users")->onDelete("set null");
             $table->string("event"); // e.g., "user.created", "institution.updated"
             $table->string("auditable_type")->nullable(); // Model class name
             $table->uuid("auditable_id")->nullable(); // Model ID
             $table->json("old_values")->nullable();
             $table->json("new_values")->nullable();
             $table->json("properties")->nullable(); // Additional context
             $table->ipAddress("ip_address")->nullable();
             $table->string("user_agent")->nullable();
             $table->timestamps();
 
             $table->index(["tenant_id", "event"]);
             $table->index(["auditable_type", "auditable_id"]);
             $table->index(["user_id", "created_at"]);
         });
     }
 
     public function down(): void
     {
         Schema::dropIfExists("audit_logs");
     }
 };
