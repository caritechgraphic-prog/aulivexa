<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("guardians", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->uuid("user_id")->nullable();
            $table->foreign("user_id")->references("id")->on("users")->onDelete("set null");
            $table->string("name");
            $table->string("email")->nullable();
            $table->string("phone")->nullable();
            $table->string("mobile")->nullable();
            $table->string("document_type")->nullable(); // CPF, BI, Passport
            $table->string("document_number")->nullable();
            $table->string("relationship"); // father, mother, guardian, other
            $table->boolean("is_primary")->default(false);
            $table->boolean("is_financial_responsible")->default(false);
            $table->boolean("receives_notifications")->default(true);
            $table->text("address")->nullable();
            $table->string("profession")->nullable();
            $table->string("workplace")->nullable();
            $table->string("work_phone")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("guardians");
    }
};

