<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('categories') && ! Schema::hasColumn('categories', 'parent_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->foreignId('parent_id')->nullable()->after('tenant_id')->constrained('categories')->nullOnDelete();
            });
        }

        foreach (['sale_items', 'transaction_items'] as $tableName) {
            if (Schema::hasTable($tableName) && ! Schema::hasColumn($tableName, 'note')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->text('note')->nullable();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['sale_items', 'transaction_items'] as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'note')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropColumn('note');
                });
            }
        }

        if (Schema::hasTable('categories') && Schema::hasColumn('categories', 'parent_id')) {
            Schema::table('categories', function (Blueprint $table) {
                $table->dropConstrainedForeignId('parent_id');
            });
        }
    }
};
