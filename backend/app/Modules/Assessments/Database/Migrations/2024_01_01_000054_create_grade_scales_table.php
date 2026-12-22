<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("grade_scales", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->string("name");
            $table->text("description")->nullable();
            $table->decimal("min_score", 5, 2);
            $table->decimal("max_score", 5, 2);
            $table->string("letter_grade");
            $table->decimal("grade_point", 5, 2);
            $table->text("description")->nullable();
            $table->string("color")->nullable();
            $table->boolean("is_default")->default(false);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("grade_scales");
    }
};

