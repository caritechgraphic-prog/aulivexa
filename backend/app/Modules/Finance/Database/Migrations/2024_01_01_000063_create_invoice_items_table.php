<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("invoice_items", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("invoice_id");
            $table->foreign("invoice_id")->references("id")->on("invoices")->onDelete("cascade");
            $table->uuid("fee_id")->nullable();
            $table->foreign("fee_id")->references("id")->on("fees")->onDelete("set null");
            $table->string("description");
            $table->integer("quantity")->default(1);
            $table->decimal("unit_price", 10, 2);
            $table->decimal("discount_amount", 10, 2)->default(0);
            $table->decimal("tax_amount", 10, 2)->default(0);
            $table->decimal("total_amount", 10, 2);
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("invoice_items");
    }
};

