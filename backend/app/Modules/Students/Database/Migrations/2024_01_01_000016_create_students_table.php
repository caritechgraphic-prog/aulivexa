<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("students", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("user_id");
            $table->foreign("user_id")->references("id")->on("users")->onDelete("cascade");
            $table->string("student_number");
            $table->string("enrollment_number")->nullable();
            $table->uuid("education_level_id")->nullable();
            $table->foreign("education_level_id")->references("id")->on("education_levels")->onDelete("set null");
            $table->uuid("branch_id")->nullable();
            $table->foreign("branch_id")->references("id")->on("branches")->onDelete("set null");
            $table->uuid("class_group_id")->nullable();
            $table->foreign("class_group_id")->references("id")->on("class_groups")->onDelete("set null");
            $table->uuid("academic_year_id")->nullable();
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("set null");
            $table->date("entry_date");
            $table->string("entry_type")->default("new"); // new, transfer, reentry
            $table->string("previous_school")->nullable();
            $table->string("status")->default("active"); // active, inactive, graduated, transferred, dropped
            $table->string("blood_type")->nullable();
            $table->string("health_insurance")->nullable();
            $table->string("health_insurance_number")->nullable();
            $table->json("allergies")->nullable();
            $table->json("medications")->nullable();
            $table->boolean("special_needs")->default(false);
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "student_number"]);
            $table->unique(["tenant_id", "user_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("students");
    }
};

