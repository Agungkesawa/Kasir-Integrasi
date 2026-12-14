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
        Schema::create('daily_reconciliations', function (Blueprint $table) {
            $table->id();
            $table->date('reconciliation_date')->unique();
            $table->decimal('gateway_total_amount', 15, 2)->default(0);
            $table->decimal('ledger_total_amount', 15, 2)->default(0);
            $table->decimal('difference_amount', 15, 2)->default(0); // boleh negatif/positif jika ada selisih
            $table->unsignedInteger('matched_count')->default(0);
            $table->unsignedInteger('mismatched_count')->default(0);
            $table->unsignedInteger('pending_count')->default(0);
            $table->enum('status', ['balanced', 'mismatched', 'pending_review'])->default('balanced');
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('reconciliation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_reconciliation_id')->constrained('daily_reconciliations')->cascadeOnDelete();
            $table->string('order_code')->index();
            $table->string('external_reference')->nullable();
            $table->decimal('gateway_amount', 15, 2)->default(0);
            $table->decimal('ledger_amount', 15, 2)->default(0);
            $table->decimal('diff_amount', 15, 2)->default(0);
            $table->enum('match_status', [
                'matched',
                'amount_mismatch',
                'missing_in_ledger',
                'missing_in_gateway',
            ])->default('matched');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('reconciliation_items');
        Schema::dropIfExists('daily_reconciliations');
    }
};
