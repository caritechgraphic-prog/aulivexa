<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("academic_enrollments", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("student_id");
            $table->foreign("student_id")->references("id")->on("students")->onDelete("cascade");
            $table->uuid("class_group_id");
            $table->foreign("class_group_id")->references("id")->on("class_groups")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->date("enrollment_date");
            $table->string("status")->default("active"); // active, cancelled, completed, transferred
            $table->string("enrollment_type")->default("new"); // new, renewal, transfer
            $table->string("previous_school")->nullable();
            $table->text("notes")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "student_id", "academic_year_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("academic_enrollments");
    }
};

