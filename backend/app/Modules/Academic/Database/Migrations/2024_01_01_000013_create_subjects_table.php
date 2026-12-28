<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("subjects", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("education_level_id")->nullable();
            $table->foreign("education_level_id")->references("id")->on("education_levels")->onDelete("set null");
            $table->string("name");
            $table->string("slug");
            $table->string("code")->nullable();
            $table->text("description")->nullable();
            $table->integer("credits")->default(0);
            $table->integer("hours_per_week")->default(0);
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "slug"]);
            $table->unique(["tenant_id", "code"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("subjects");
    }
};

