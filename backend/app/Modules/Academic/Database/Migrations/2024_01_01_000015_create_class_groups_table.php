<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("class_groups", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("branch_id");
            $table->foreign("branch_id")->references("id")->on("branches")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->uuid("education_level_id")->nullable();
            $table->foreign("education_level_id")->references("id")->on("education_levels")->onDelete("set null");
            $table->uuid("academic_program_id")->nullable();
            $table->foreign("academic_program_id")->references("id")->on("academic_programs")->onDelete("set null");
            $table->string("name");
            $table->string("slug");
            $table->string("code")->nullable();
            $table->integer("capacity")->default(30);
            $table->integer("current_students")->default(0);
            $table->string("shift")->nullable(); // morning, afternoon, evening, full_time
            $table->uuid("room_id")->nullable();
            $table->foreign("room_id")->references("id")->on("classrooms")->onDelete("set null");
            $table->uuid("teacher_id")->nullable();
            $table->foreign("teacher_id")->references("id")->on("users")->onDelete("set null");
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "academic_year_id", "slug"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("class_groups");
    }
};

