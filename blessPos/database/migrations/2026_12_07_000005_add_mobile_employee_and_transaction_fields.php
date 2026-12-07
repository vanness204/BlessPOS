<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('employees') && ! Schema::hasColumn('employees', 'pin_hash')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('pin_hash')->nullable();
            });
        }

        if (! Schema::hasTable('transactions')) {
            return;
        }

        Schema::table('transactions', function (Blueprint $table) {
            if (! Schema::hasColumn('transactions', 'employee_id')) {
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
            }
            if (! Schema::hasColumn('transactions', 'local_id')) {
                $table->string('local_id', 100)->nullable();
            }
            if (! Schema::hasColumn('transactions', 'reference_number')) {
                $table->string('reference_number', 150)->nullable();
            }
            if (! Schema::hasColumn('transactions', 'device_identifier')) {
                $table->string('device_identifier', 100)->nullable();
            }
        });

        if (! collect(Schema::getIndexes('transactions'))->contains('name', 'transactions_tenant_id_local_id_unique')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unique(['tenant_id', 'local_id']);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('transactions')) {
            if (collect(Schema::getIndexes('transactions'))->contains('name', 'transactions_tenant_id_local_id_unique')) {
                Schema::table('transactions', function (Blueprint $table) {
                    $table->dropUnique('transactions_tenant_id_local_id_unique');
                });
            }

            Schema::table('transactions', function (Blueprint $table) {
                if (Schema::hasColumn('transactions', 'employee_id')) {
                    $table->dropForeign(['employee_id']);
                }

                foreach (['employee_id', 'local_id', 'reference_number', 'device_identifier'] as $column) {
                    if (Schema::hasColumn('transactions', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('employees') && Schema::hasColumn('employees', 'pin_hash')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->dropColumn('pin_hash');
            });
        }
    }
};
