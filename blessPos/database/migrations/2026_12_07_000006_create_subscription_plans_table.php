<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('price');
            $table->string('billing_period', 20)->default('yearly');
            $table->json('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'price']);
        });

        DB::table('subscription_plans')->insert([
            'name' => 'Bless POS All in One',
            'description' => 'Paket lengkap untuk mengelola penjualan dan operasional bisnis.',
            'price' => 2500000,
            'billing_period' => 'yearly',
            'features' => json_encode([
                'Kasir dan transaksi POS',
                'Produk, inventory, dan pembelian',
                'Karyawan, absensi, dan laporan',
                'Dukungan untuk operasional multi-outlet',
            ]),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('subscription_plans');
    }
};
