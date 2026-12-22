<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("program_versions", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("academic_program_id");
            $table->foreign("academic_program_id")->references("id")->on("academic_programs")->onDelete("cascade");
            $table->string("name");
            $table->string("version");
            $table->text("description")->nullable();
            $table->integer("start_year");
            $table->integer("end_year")->nullable();
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "academic_program_id", "version"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("program_versions");
    }
};

