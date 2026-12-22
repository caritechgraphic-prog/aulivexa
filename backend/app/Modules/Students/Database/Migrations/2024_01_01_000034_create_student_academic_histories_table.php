<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("student_academic_histories", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->uuid("class_group_id")->nullable();
            $table->foreign("class_group_id")->references("id")->on("class_groups")->onDelete("set null");
            $table->uuid("education_level_id")->nullable();
            $table->foreign("education_level_id")->references("id")->on("education_levels")->onDelete("set null");
            $table->uuid("academic_program_id")->nullable();
            $table->foreign("academic_program_id")->references("id")->on("academic_programs")->onDelete("set null");
            $table->string("status"); // promoted, retained, transferred, graduated, dropped
            $table->decimal("final_average", 5, 2)->nullable();
            $table->decimal("attendance_percentage", 5, 2)->nullable();
            $table->string("conduct_grade")->nullable();
            $table->text("observations")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("student_academic_histories");
    }
};

