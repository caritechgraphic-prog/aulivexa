<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("teachers", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("user_id");
            $table->foreign("user_id")->references("id")->on("users")->onDelete("cascade");
            $table->string("employee_number");
            $table->uuid("branch_id")->nullable();
            $table->foreign("branch_id")->references("id")->on("branches")->onDelete("set null");
            $table->date("hire_date");
            $table->string("contract_type")->default("full_time"); // full_time, part_time, contractor, substitute
            $table->string("status")->default("active"); // active, inactive, on_leave, terminated
            $table->string("qualification")->nullable();
            $table->string("specialization")->nullable();
            $table->string("department")->nullable();
            $table->json("qualifications")->nullable();
            $table->json("subjects")->nullable();
            $table->json("education_levels")->nullable();
            $table->integer("max_hours_per_week")->default(40);
            $table->decimal("hourly_rate", 10, 2)->nullable();
            $table->decimal("monthly_salary", 10, 2)->nullable();
            $table->json("bank_account")->nullable();
            $table->string("emergency_contact")->nullable();
            $table->string("emergency_phone")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "employee_number"]);
            $table->unique(["tenant_id", "user_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("teachers");
    }
};

