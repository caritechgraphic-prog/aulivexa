<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("academic_years", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("branch_id")->nullable();
            $table->foreign("branch_id")->references("id")->on("branches")->onDelete("set null");
            $table->string("name");
            $table->string("slug");
            $table->date("start_date");
            $table->date("end_date");
            $table->boolean("is_current")->default(false);
            $table->json("settings")->nullable();
            $table->enum("status", ["active", "inactive", "archived"])->default("active");
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "slug"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("academic_years");
    }
};

