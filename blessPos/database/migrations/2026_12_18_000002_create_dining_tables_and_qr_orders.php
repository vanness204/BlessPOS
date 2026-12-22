<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dining_tables')) {
            Schema::create('dining_tables', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->unsignedBigInteger('outlet_id')->nullable()->index();
                $table->string('floor', 80);
                $table->string('table_number', 80);
                $table->unsignedSmallInteger('capacity')->default(4);
                $table->string('qr_token', 64)->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['tenant_id', 'floor', 'is_active']);
            });
        }

        if (! Schema::hasTable('table_sessions')) {
            Schema::create('table_sessions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('dining_table_id')->constrained('dining_tables')->restrictOnDelete();
                $table->unsignedSmallInteger('customer_count')->default(1);
                $table->string('status', 20)->default('open');
                $table->decimal('total_amount', 18, 2)->default(0);
                $table->timestamp('opened_at')->useCurrent();
                $table->timestamp('closed_at')->nullable();
                $table->unsignedBigInteger('opened_by')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['dining_table_id', 'status']);
            });
        }

        if (! Schema::hasTable('customer_qr_orders')) {
            Schema::create('customer_qr_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
                $table->foreignId('dining_table_id')->constrained('dining_tables')->restrictOnDelete();
                $table->foreignId('table_session_id')->nullable()->constrained('table_sessions')->nullOnDelete();
                $table->string('order_number', 40);
                $table->string('customer_name', 120)->nullable();
                $table->string('phone', 30)->nullable();
                $table->string('status', 20)->default('pending');
                $table->decimal('total_amount', 18, 2)->default(0);
                $table->text('notes')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->unsignedBigInteger('accepted_by')->nullable();
                $table->timestamps();

                $table->unique(['tenant_id', 'order_number']);
                $table->index(['tenant_id', 'status', 'created_at']);
                $table->index(['dining_table_id', 'status']);
            });
        }

        if (! Schema::hasTable('customer_qr_order_items')) {
            Schema::create('customer_qr_order_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('customer_qr_order_id')->constrained('customer_qr_orders')->cascadeOnDelete();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_name', 180);
                $table->unsignedInteger('quantity');
                $table->decimal('unit_price', 18, 2);
                $table->decimal('line_total', 18, 2);
                $table->text('note')->nullable();
                $table->timestamps();
            });
        }

        foreach (['transactions', 'sales'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'table_session_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->unsignedBigInteger('table_session_id')->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['transactions', 'sales'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'table_session_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('table_session_id');
                });
            }
        }

        Schema::dropIfExists('customer_qr_order_items');
        Schema::dropIfExists('customer_qr_orders');
        Schema::dropIfExists('table_sessions');
        Schema::dropIfExists('dining_tables');
    }
};
