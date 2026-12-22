<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("teacher_evaluations", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("teacher_id");
            $table->foreign("teacher_id")->references("id")->on("teachers")->onDelete("cascade");
            $table->uuid("evaluator_id");
            $table->foreign("evaluator_id")->references("id")->on("users")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->string("period"); // monthly, quarterly, semester, annual
            $table->date("evaluation_date");
            $table->json("criteria"); // JSON with scores for each criterion
            $table->decimal("overall_score", 5, 2);
            $table->text("strengths")->nullable();
            $table->text("areas_for_improvement")->nullable();
            $table->text("goals")->nullable();
            $table->string("status")->default("draft"); // draft, completed, reviewed
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("teacher_evaluations");
    }
};

