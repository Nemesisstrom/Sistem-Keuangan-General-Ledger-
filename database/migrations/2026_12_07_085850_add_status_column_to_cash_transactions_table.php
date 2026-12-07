<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_transactions', function (Blueprint $table) {
            if (!Schema::hasColumn('cash_transactions', 'status')) {
                $table->string('status')->default('draft')->after('description');
            }
            if (!Schema::hasColumn('cash_transactions', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('cash_transactions', 'approved_at')) {
                $table->timestamp('approved_at')->nullable();
            }
            if (!Schema::hasColumn('cash_transactions', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('cash_transactions', function (Blueprint $table) {
            $columns = array_values(array_filter(
                ['status', 'approved_by', 'approved_at', 'rejection_reason'],
                fn (string $column) => Schema::hasColumn('cash_transactions', $column)
            ));

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
