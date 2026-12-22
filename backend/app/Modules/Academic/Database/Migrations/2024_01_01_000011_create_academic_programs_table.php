<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("academic_programs", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("education_level_id");
            $table->foreign("education_level_id")->references("id")->on("education_levels")->onDelete("cascade");
            $table->string("name");
            $table->string("slug");
            $table->text("description")->nullable();
            $table->integer("duration_years")->default(1);
            $table->integer("total_credits")->default(0);
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "slug"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("academic_programs");
    }
};

