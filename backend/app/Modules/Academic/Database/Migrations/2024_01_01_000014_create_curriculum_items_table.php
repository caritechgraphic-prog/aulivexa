<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("curriculum_items", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("program_version_id");
            $table->foreign("program_version_id")->references("id")->on("program_versions")->onDelete("cascade");
            $table->uuid("subject_id");
            $table->foreign("subject_id")->references("id")->on("subjects")->onDelete("cascade");
            $table->string("name");
            $table->text("description")->nullable();
            $table->integer("credits")->default(0);
            $table->integer("hours_per_week")->default(0);
            $table->integer("semester")->nullable();
            $table->integer("year")->nullable();
            $table->boolean("is_mandatory")->default(true);
            $table->json("prerequisites")->nullable();
            $table->integer("order")->default(0);
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("curriculum_items");
    }
};

