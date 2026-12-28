<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("expense_categories", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->string("name");
            $table->string("slug");
            $table->text("description")->nullable();
            $table->uuid("parent_id")->nullable();
            $table->foreign("parent_id")->references("id")->on("expense_categories")->onDelete("set null");
            $table->boolean("is_active")->default(true);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "slug"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("expense_categories");
    }
};

