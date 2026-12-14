<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('journal_entries', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->index()->after('order_id');
        });

        Schema::table('daily_reconciliations', function (Blueprint $table) {
            $table->decimal('cash_total_amount', 15, 2)->default(0)->after('ledger_total_amount');
            $table->decimal('qris_total_amount', 15, 2)->default(0)->after('cash_total_amount');
        });

        Schema::table('reconciliation_items', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->index()->after('external_reference');
        });
    }

    public function down(): void
    {
        Schema::table('reconciliation_items', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });

        Schema::table('daily_reconciliations', function (Blueprint $table) {
            $table->dropColumn(['cash_total_amount', 'qris_total_amount']);
        });

        Schema::table('journal_entries', function (Blueprint $table) {
            $table->dropColumn('payment_method');
        });
    }
};
