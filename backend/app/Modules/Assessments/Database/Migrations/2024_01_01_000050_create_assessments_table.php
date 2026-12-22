<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("assessments", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->uuid("academic_period_id");
            $table->foreign("academic_period_id")->references("id")->on("academic_periods")->onDelete("cascade");
            $table->uuid("course_offering_id");
            $table->foreign("course_offering_id")->references("id")->on("course_offerings")->onDelete("cascade");
            $table->string("name");
            $table->string("type"); // test, exam, assignment, project, presentation, participation, other
            $table->text("description")->nullable();
            $table->decimal("max_score", 5, 2)->default(100);
            $table->decimal("weight", 5, 2)->default(100); // peso na média final (0-100)
            $table->date("date");
            $table->time("start_time")->nullable();
            $table->time("end_time")->nullable();
            $table->string("location")->nullable();
            $table->boolean("is_published")->default(false);
            $table->timestamp("published_at")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("assessments");
    }
};

