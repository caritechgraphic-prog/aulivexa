<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("receipts", function (Blueprint $table) {
            $table->uuid("id")->primary();
            $table->uuid("tenant_id");
            $table->foreign("tenant_id")->references("id")->on("tenants")->onDelete("cascade");
            $table->uuid("payment_id");
            $table->foreign("payment_id")->references("id")->on("payments")->onDelete("cascade");
            $table->string("receipt_number");
            $table->string("series");
            $table->timestamp("issued_at");
            $table->string("status")->default("issued"); // issued, cancelled
            $table->string("pdf_path")->nullable();
            $table->json("settings")->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(["tenant_id", "series", "receipt_number"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("receipts");
    }
};

