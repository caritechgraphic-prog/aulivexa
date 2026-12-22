<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("grades", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("academic_enrollment_id");
            $table->foreign("academic_enrollment_id")->references("id")->on("academic_enrollments")->onDelete("cascade");
            $table->uuid("assessment_id");
            $table->foreign("assessment_id")->references("id")->on("assessments")->onDelete("cascade");
            $table->uuid("academic_period_id");
            $table->foreign("academic_period_id")->references("id")->on("academic_periods")->onDelete("cascade");
            $table->decimal("score", 5, 2);
            $table->string("letter_grade")->nullable();
            $table->string("status")->default("draft"); // draft, published, reviewed, appealed
            $table->uuid("graded_by")->nullable();
            $table->foreign("graded_by")->references("id")->on("users")->onDelete("set null");
            $table->timestamp("graded_at")->nullable();
            $table->text("feedback")->nullable();
            $table->boolean("is_final")->default(false);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "academic_enrollment_id", "assessment_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("grades");
    }
};

