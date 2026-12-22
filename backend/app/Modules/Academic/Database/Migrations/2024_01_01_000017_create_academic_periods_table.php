<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("academic_periods", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("academic_year_id");
            $table->foreign("academic_year_id")->references("id")->on("academic_years")->onDelete("cascade");
            $table->string("name");
            $table->string("slug");
            $table->string("type"); // semester, trimester, quarter, bimester
            $table->date("start_date");
            $table->date("end_date");
            $table->boolean("is_current")->default(false);
            $table->boolean("is_grading_period")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "academic_year_id", "slug"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("academic_periods");
    }
};

