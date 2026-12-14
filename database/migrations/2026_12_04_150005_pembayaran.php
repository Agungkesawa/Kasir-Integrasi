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
        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->string('provider', 30)->default('midtrans');
            $table->string('payment_type', 40)->nullable(); // misal: qris, bank_transfer, gopay
            $table->string('external_reference')->unique(); // bisa pakai order_code atau midtrans order_id
            $table->string('transaction_id')->nullable()->index(); // ID transaksi dari Midtrans
            $table->decimal('gross_amount', 15, 2);
            $table->enum('status', [
                'pending',
                'settlement',
                'capture',
                'expire',
                'cancel',
                'deny',
                'failed',
            ])->default('pending');
            $table->json('payment_payload')->nullable(); // simpan VA number, QR string, snap token/URL
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();
        });

        Schema::create('payment_callbacks', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key')->unique();
            $table->string('external_reference')->nullable()->index();
            $table->string('transaction_status', 30)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->json('payload');
            $table->enum('process_status', [
                'received',
                'processed',
                'ignored_duplicate',
                'invalid_signature',
                'failed',
            ])->default('received');
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('payment_callbacks');
        Schema::dropIfExists('payment_transactions');
    }
};
