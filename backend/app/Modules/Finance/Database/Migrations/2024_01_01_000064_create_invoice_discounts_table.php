<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("invoice_discounts", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("invoice_id");
            $table->foreign("invoice_id")->references("id")->on("invoices")->onDelete("cascade");
            $table->uuid("discount_id");
            $table->foreign("discount_id")->references("id")->on("discounts")->onDelete("cascade");
            $table->decimal("amount", 10, 2);
            $table->json("settings")->nullable();
            $table->timestamps();

            $table->unique(["tenant_id", "invoice_id", "discount_id"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("invoice_discounts");
    }
};

