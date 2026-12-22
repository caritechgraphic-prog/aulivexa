<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("course_offerings", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->uuid("class_group_id");
            $table->foreign("class_group_id")->references("id")->on("class_groups")->onDelete("cascade");
            $table->uuid("subject_id");
            $table->foreign("subject_id")->references("id")->on("subjects")->onDelete("cascade");
            $table->uuid("academic_program_id")->nullable();
            $table->foreign("academic_program_id")->references("id")->on("academic_programs")->onDelete("set null");
            $table->uuid("program_version_id")->nullable();
            $table->foreign("program_version_id")->references("id")->on("program_versions")->onDelete("set null");
            $table->uuid("teacher_id")->nullable();
            $table->foreign("teacher_id")->references("id")->on("users")->onDelete("set null");
            $table->string("name");
            $table->string("code");
            $table->integer("credits")->default(0);
            $table->integer("hours_per_week")->default(0);
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "class_group_id", "subject_id", "academic_year_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("course_offerings");
    }
};

