<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tenants') && ! Schema::hasColumn('tenants', 'subscription_ends_at')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->timestamp('subscription_ends_at')->nullable();
            });
        }

        if (! Schema::hasTable('subscription_payment_requests')) {
            Schema::create('subscription_payment_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->restrictOnDelete();
                $table->unsignedBigInteger('subscription_plan_id');
                $table->string('plan_name', 150);
                $table->string('billing_period', 20);
                $table->unsignedBigInteger('amount');
                $table->string('payment_method', 30);
                $table->string('reference_number', 100)->nullable();
                $table->string('status', 30)->default('pending');
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->text('review_note')->nullable();
                $table->timestamps();

                $table->index(['tenant_id', 'status']);
                $table->index(['status', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_payment_requests');

        if (Schema::hasTable('tenants') && Schema::hasColumn('tenants', 'subscription_ends_at')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->dropColumn('subscription_ends_at');
            });
        }
    }
};
