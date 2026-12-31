<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_invoices', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('tenant_id');
            $table->foreign('tenant_id')->references('id')->on('tenants')->onDelete('cascade');
            $table->uuid('subscription_id');
            $table->foreign('subscription_id')->references('id')->on('subscriptions')->onDelete('cascade');
            $table->string('invoice_number')->unique();
            $table->string('status'); // draft, open, paid, void, uncollectible
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('MZN');
            $table->string('billing_cycle'); // monthly, yearly
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date');
            $table->timestamp('paid_at')->nullable();
            $table->string('pdf_url')->nullable();
            $table->string('stripe_invoice_id')->nullable()->unique();
            $table->string('paddle_transaction_id')->nullable()->unique();
            $table->json('metadata')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'status']);
            $table->index(['subscription_id', 'status']);
            $table->index(['due_date', 'status']);
            $table->index(['stripe_invoice_id']);
            $table->index(['paddle_transaction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_invoices');
    }
};
