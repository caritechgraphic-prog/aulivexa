<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("criterion_grades", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("criterion_id");
            $table->foreign("criterion_id")->references("id")->on("assessment_criteria")->onDelete("cascade");
            $table->uuid("grade_id");
            $table->foreign("grade_id")->references("id")->on("grades")->onDelete("cascade");
            $table->decimal("score", 5, 2);
            $table->text("feedback")->nullable();
            $table->timestamps();

            $table->unique(["tenant_id", "criterion_id", "grade_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("criterion_grades");
    }
};

