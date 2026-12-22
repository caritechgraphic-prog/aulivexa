<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("assessment_criteria", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("assessment_id");
            $table->foreign("assessment_id")->references("id")->on("assessments")->onDelete("cascade");
            $table->string("name");
            $table->text("description")->nullable();
            $table->decimal("max_score", 5, 2)->default(100);
            $table->decimal("weight", 5, 2)->default(100);
            $table->integer("order")->default(0);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("assessment_criteria");
    }
};

