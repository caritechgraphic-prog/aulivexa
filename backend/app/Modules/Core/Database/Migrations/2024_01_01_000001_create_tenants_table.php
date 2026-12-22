<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("tenants", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->string("name");
            $table->string("slug")->unique();
            $table->string("email")->unique();
            $table->string("phone")->nullable();
            $table->text("address")->nullable();
            $table->string("logo")->nullable();
            $table->json("settings")->nullable();
            $table->enum("status", ["active", "suspended", "trial", "cancelled"])->default("trial");
            $table->timestamp("trial_ends_at")->nullable();
            $table->string("subscription_id")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("tenants");
    }
};

