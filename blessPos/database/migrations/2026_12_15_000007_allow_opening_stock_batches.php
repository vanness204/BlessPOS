<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropForeign(['purchase_id']);
            $table->dropForeign(['purchase_item_id']);
            $table->unsignedBigInteger('purchase_id')->nullable()->change();
            $table->unsignedBigInteger('purchase_item_id')->nullable()->change();
        });

        Schema::table('product_batches', function (Blueprint $table) {
            $table->foreign('purchase_id')->references('id')->on('purchases')->cascadeOnDelete();
            $table->foreign('purchase_item_id')->references('id')->on('purchase_items')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('product_batches')->whereNull('purchase_id')->orWhereNull('purchase_item_id')->exists()) {
            throw new RuntimeException('Hapus atau ubah batch stok awal sebelum membatalkan migrasi ini.');
        }

        Schema::table('product_batches', function (Blueprint $table) {
            $table->dropForeign(['purchase_id']);
            $table->dropForeign(['purchase_item_id']);
            $table->unsignedBigInteger('purchase_id')->nullable(false)->change();
            $table->unsignedBigInteger('purchase_item_id')->nullable(false)->change();
        });

        Schema::table('product_batches', function (Blueprint $table) {
            $table->foreign('purchase_id')->references('id')->on('purchases')->cascadeOnDelete();
            $table->foreign('purchase_item_id')->references('id')->on('purchase_items')->cascadeOnDelete();
        });
    }
};
