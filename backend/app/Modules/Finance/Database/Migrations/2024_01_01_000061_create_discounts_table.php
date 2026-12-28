<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("discounts", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("fee_id")->nullable();
            $table->foreign("fee_id")->references("id")->on("fees")->onDelete("cascade");
            $table->string("name");
            $table->string("code");
            $table->text("description")->nullable();
            $table->string("type"); // percentage, fixed_amount
            $table->decimal("value", 10, 2);
            $table->integer("max_uses")->nullable();
            $table->integer("used_count")->default(0);
            $table->date("valid_from");
            $table->date("valid_until");
            $table->boolean("is_active")->default(true);
            $table->json("conditions")->nullable(); // student criteria, sibling discount, merit, financial need, etc.
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "code"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("discounts");
    }
};

