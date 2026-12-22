<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("branches", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->string("name");
            $table->string("slug");
            $table->string("email")->nullable();
            $table->string("phone")->nullable();
            $table->text("address")->nullable();
            $table->boolean("is_main")->default(false);
            $table->json("settings")->nullable();
            $table->enum("status", ["active", "inactive"])->default("active");
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "slug"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("branches");
    }
};

