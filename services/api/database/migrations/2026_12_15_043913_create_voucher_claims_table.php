<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('voucher_claims', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('discount_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->string('code', 50);
            $table->string('status', 20)->default('claimed');
            $table->timestamp('used_at')->nullable();
            $table->unsignedBigInteger('sale_id')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'code', 'status']);
        });

        Schema::create('gift_card_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('gift_card_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->decimal('amount', 18, 2);
            $table->unsignedBigInteger('sale_id')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'gift_card_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gift_card_transactions');
        Schema::dropIfExists('voucher_claims');
    }
};
