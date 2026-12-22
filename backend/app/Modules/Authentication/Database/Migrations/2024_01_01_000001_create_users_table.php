 <?php
 
 use Illuminate\Database\Migrations\Migration;
 use Illuminate\Database\Schema\Blueprint;
 use Illuminate\Support\Facades\Schema;
 
 return new class extends Migration
 {
     public function up(): void
     {
         Schema::create("users", function (Blueprint $table) {
             $table->uuid("id")->primary();
             $table->string("name");
             $table->string("email")->unique();
             $table->timestamp("email_verified_at")->nullable();
             $table->string("password");
             $table->string("phone")->nullable();
             $table->string("avatar")->nullable();
             $table->date("birth_date")->nullable();
             $table->enum("gender", ["M", "F", "O"])->nullable();
             $table->string("document_type")->nullable(); // CPF, RG, Passport, etc.
             $table->string("document_number")->nullable();
             $table->text("address")->nullable();
             $table->string("emergency_contact")->nullable();
             $table->string("emergency_phone")->nullable();
             $table->boolean("is_active")->default(true);
             $table->uuid("tenant_id")->nullable();
             $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("set null");
             $table->uuid("branch_id")->nullable();
             $table->foreign("branch_id")->references("id")->on("branches")->onDelete("set null");
             $table->timestamp("last_login_at")->nullable();
             $table->json("settings")->nullable();
             $table->rememberToken();
             $table->timestamps();
             $table->softDeletes();
 
             $table->index(["tenant_id", "is_active"]);
             $table->index("email");
         });
     }
 
     public function down(): void
     {
         Schema::dropIfExists("users");
     }
 };
