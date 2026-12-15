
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
        // Tambahkan saldo poin pada tabel customers
        if (!Schema::hasColumn('customers', 'points_balance')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->unsignedBigInteger('points_balance')
                    ->default(0);
            });
        }

        // Tambahkan relasi customer pada tabel transactions
        if (!Schema::hasColumn('transactions', 'customer_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->foreignId('customer_id')
                    ->nullable()
                    ->constrained('customers')
                    ->nullOnDelete();
            });
        }

        // Buat tabel riwayat transaksi poin loyalitas
        if (!Schema::hasTable('loyalty_point_transactions')) {
            Schema::create('loyalty_point_transactions', function (Blueprint $table) {
                $table->id();

                $table->foreignId('tenant_id')
                    ->constrained('tenants')
                    ->cascadeOnDelete();

                $table->foreignId('customer_id')
                    ->constrained('customers')
                    ->cascadeOnDelete();

                $table->foreignId('transaction_id')
                    ->nullable()
                    ->constrained('transactions')
                    ->nullOnDelete();

                $table->string('type', 20);

                $table->unsignedInteger('points');

                $table->timestamp('created_at')
                    ->useCurrent();

                // Index dengan nama pendek agar tidak melebihi batas MariaDB
                $table->index(
                    ['tenant_id', 'customer_id', 'created_at'],
                    'loyalty_trans_tenant_customer_created_idx'
                );
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('loyalty_point_transactions');

        // Hapus customer_id jika kolom dibuat oleh migration ini
        if (Schema::hasColumn('transactions', 'customer_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropForeign(['customer_id']);
                $table->dropColumn('customer_id');
            });
        }

        // Hapus points_balance jika kolom dibuat oleh migration ini
        if (Schema::hasColumn('customers', 'points_balance')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('points_balance');
            });
        }
    }
};
