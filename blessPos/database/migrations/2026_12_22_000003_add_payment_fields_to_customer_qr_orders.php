<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('customer_qr_orders')) {
            return;
        }

        Schema::table('customer_qr_orders', function (Blueprint $table) {
            if (! Schema::hasColumn('customer_qr_orders', 'payment_status')) {
                $table->string('payment_status', 20)->default('unpaid');
            }
            if (! Schema::hasColumn('customer_qr_orders', 'transaction_id')) {
                $table->unsignedBigInteger('transaction_id')->nullable();
            }
            if (! Schema::hasColumn('customer_qr_orders', 'paid_at')) {
                $table->timestamp('paid_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('customer_qr_orders')) {
            return;
        }

        Schema::table('customer_qr_orders', function (Blueprint $table) {
            foreach (['paid_at', 'transaction_id', 'payment_status'] as $column) {
                if (Schema::hasColumn('customer_qr_orders', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
