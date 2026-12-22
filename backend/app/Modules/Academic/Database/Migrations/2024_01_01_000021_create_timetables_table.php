<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("timetables", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->uuid("class_group_id");
            $table->foreign("class_group_id")->references("id")->on("class_groups")->onDelete("cascade");
            $table->uuid("course_offering_id");
            $table->foreign("course_offering_id")->references("id")->on("course_offerings")->onDelete("cascade");
            $table->uuid("classroom_id");
            $table->foreign("classroom_id")->references("id")->on("classrooms")->onDelete("cascade");
            $table->uuid("teacher_id");
            $table->foreign("teacher_id")->references("id")->on("users")->onDelete("cascade");
            $table->integer("day_of_week"); // 0=Sunday, 1=Monday, ..., 6=Saturday
            $table->time("start_time");
            $table->time("end_time");
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("timetables");
    }
};

