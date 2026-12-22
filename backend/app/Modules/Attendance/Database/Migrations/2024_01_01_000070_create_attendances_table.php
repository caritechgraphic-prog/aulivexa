<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("attendances", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("academic_enrollment_id");
            $table->foreign("academic_enrollment_id")->references("id")->on("academic_enrollments")->onDelete("cascade");
            $table->uuid("course_offering_id");
            $table->foreign("course_offering_id")->references("id")->on("course_offerings")->onDelete("cascade");
            $table->uuid("teacher_id");
            $table->foreign("teacher_id")->references("id")->on("users")->onDelete("cascade");
            $table->date("date");
            $table->string("status"); // present, absent, late, justified_absent, excused
            $table->text("justification")->nullable();
            $table->uuid("justified_by")->nullable();
            $table->foreign("justified_by")->references("id")->on("users")->onDelete("set null");
            $table->timestamp("justified_at")->nullable();
            $table->time("check_in_time")->nullable();
            $table->time("check_out_time")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "academic_enrollment_id", "course_offering_id", "date"]);
            $table->index(["tenant_id", "date"]);
            $table->index(["tenant_id", "course_offering_id", "date"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("attendances");
    }
};

