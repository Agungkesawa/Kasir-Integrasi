<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

class PaymentCallbackController extends Controller
{
    public function __construct(private readonly LedgerService $ledgerService)
    {
    }

    public function handleMidtrans(Request $request)
    {
        $payload = $request->all();

        Log::info('Midtrans callback masuk', $payload);

        $orderCode = (string) ($payload['order_id'] ?? '');
        $statusCode = (string) ($payload['status_code'] ?? '');
        $grossAmount = (string) ($payload['gross_amount'] ?? '');
        $signatureKey = (string) ($payload['signature_key'] ?? '');
        $transactionStatus = (string) ($payload['transaction_status'] ?? '');
        $fraudStatus = (string) ($payload['fraud_status'] ?? 'accept');
        $transactionId = (string) ($payload['transaction_id'] ?? '');
        $paymentType = (string) ($payload['payment_type'] ?? '');

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            Log::error('MIDTRANS_SERVER_KEY / config services.midtrans.server_key kosong.');

            return response()->json([
                'message' => 'Konfigurasi Server Key Midtrans belum diatur.',
            ], 500);
        }

        $expectedSignature = hash('sha512', $orderCode . $statusCode . $grossAmount . $serverKey);
        $signatureValid = hash_equals($expectedSignature, $signatureKey);

        // Signature tidak cocok: verifikasi langsung ke Midtrans Status API
        // (memakai Server Key kita), lalu pakai status dari Midtrans sebagai kebenaran.
        if (! $signatureValid && $orderCode !== '') {
            $verified = $this->verifyWithMidtransStatusApi($orderCode, $grossAmount, $serverKey);

            if ($verified !== null) {
                $signatureValid = true;
                $transactionStatus = (string) ($verified['transaction_status'] ?? $transactionStatus);
                $fraudStatus = (string) ($verified['fraud_status'] ?? $fraudStatus);
                $transactionId = (string) ($verified['transaction_id'] ?? $transactionId);
                $paymentType = (string) ($verified['payment_type'] ?? $paymentType);

                Log::info('Callback Midtrans diverifikasi lewat Status API', [
                    'order_id' => $orderCode,
                    'transaction_status' => $transactionStatus,
                ]);
            }
        }

        $idempotencyKey = hash('sha256', implode('|', [
            $orderCode,
            $statusCode,
            $grossAmount,
            $transactionStatus,
            $fraudStatus,
            (string) ($payload['settlement_time'] ?? ($payload['transaction_time'] ?? '')),
        ]));

        // Signature tidak valid: catat, jangan proses, tetap balas 200
        // (Midtrans hanya menerima HTTP 200, termasuk untuk tombol Test).
        if (! $signatureValid) {
            Log::warning('Midtrans signature tidak valid', [
                'order_id' => $orderCode,
                'status_code' => $statusCode,
                'gross_amount' => $grossAmount,
            ]);

            try {
                $existing = DB::table('payment_callbacks')
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if (! $existing) {
                    DB::table('payment_callbacks')->insert([
                        'idempotency_key' => $idempotencyKey,
                        'external_reference' => $orderCode ?: null,
                        'transaction_status' => $transactionStatus ?: null,
                        'signature_valid' => false,
                        'payload' => json_encode($payload),
                        'process_status' => 'invalid_signature',
                        'error_message' => 'Signature key tidak valid.',
                        'processed_at' => now(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } elseif ($existing->process_status !== 'processed') {
                    DB::table('payment_callbacks')
                        ->where('id', $existing->id)
                        ->update([
                            'signature_valid' => false,
                            'process_status' => 'invalid_signature',
                            'error_message' => 'Signature key tidak valid.',
                            'processed_at' => now(),
                            'updated_at' => now(),
                        ]);
                }
            } catch (Throwable $e) {
                Log::error('Gagal mencatat callback invalid ke database: ' . $e->getMessage());
            }

            return response()->json([
                'message' => 'Callback diterima tetapi signature tidak valid, diabaikan.',
            ], 200);
        }

        $existingCallback = DB::table('payment_callbacks')
            ->where('idempotency_key', $idempotencyKey)
            ->first();

        if ($existingCallback && $existingCallback->process_status === 'processed') {
            return response()->json([
                'message' => 'Callback sudah diproses sebelumnya (idempotent).',
            ], 200);
        }

        $callbackId = $existingCallback?->id;
        if (! $callbackId) {
            $callbackId = DB::table('payment_callbacks')->insertGetId([
                'idempotency_key' => $idempotencyKey,
                'external_reference' => $orderCode ?: null,
                'transaction_status' => $transactionStatus ?: null,
                'signature_valid' => true,
                'payload' => json_encode($payload),
                'process_status' => 'received',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        try {
            DB::transaction(function () use (
                $callbackId,
                $orderCode,
                $transactionStatus,
                $fraudStatus,
                $transactionId,
                $paymentType,
                $payload
            ) {
                $paymentTx = DB::table('payment_transactions')
                    ->where('external_reference', $orderCode)
                    ->lockForUpdate()
                    ->first();

                if (! $paymentTx) {
                    throw new RuntimeException("Transaksi pembayaran untuk order_code {$orderCode} tidak ditemukan.");
                }

                $order = DB::table('orders')
                    ->where('id', $paymentTx->order_id)
                    ->lockForUpdate()
                    ->first();

                if (! $order) {
                    throw new RuntimeException("Order {$orderCode} tidak ditemukan.");
                }

                $mappedPaymentStatus = match ($transactionStatus) {
                    'settlement' => 'settlement',
                    'capture' => $fraudStatus === 'accept' ? 'capture' : 'deny',
                    'expire' => 'expire',
                    'cancel' => 'cancel',
                    'deny' => 'deny',
                    default => 'pending',
                };

                $isPaid = in_array($mappedPaymentStatus, ['settlement', 'capture'], true);

                $mergedPayload = json_decode($paymentTx->payment_payload ?? '{}', true) ?: [];
                $mergedPayload['last_callback'] = $payload;

                DB::table('payment_transactions')
                    ->where('id', $paymentTx->id)
                    ->update([
                        'payment_type' => $paymentType !== '' ? $paymentType : $paymentTx->payment_type,
                        'transaction_id' => $transactionId !== '' ? $transactionId : $paymentTx->transaction_id,
                        'status' => $mappedPaymentStatus,
                        'payment_payload' => json_encode($mergedPayload),
                        'settled_at' => $isPaid ? ($paymentTx->settled_at ?? now()) : $paymentTx->settled_at,
                        'updated_at' => now(),
                    ]);

                if ($isPaid) {
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'status' => 'paid',
                            'paid_at' => $order->paid_at ?? now(),
                            'updated_at' => now(),
                        ]);

                    $refId = $transactionId !== '' ? $transactionId : $orderCode;
                    $this->ledgerService->recordPaidOrder($order, $refId, 'qris');
                } elseif (in_array($mappedPaymentStatus, ['expire', 'cancel', 'deny'], true)) {
                    $orderStatus = $mappedPaymentStatus === 'expire' ? 'expired' : 'failed';
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'status' => $orderStatus,
                            'updated_at' => now(),
                        ]);
                }

                DB::table('payment_callbacks')
                    ->where('id', $callbackId)
                    ->update([
                        'signature_valid' => true,
                        'process_status' => 'processed',
                        'error_message' => null,
                        'processed_at' => now(),
                        'updated_at' => now(),
                    ]);
            });

            return response()->json([
                'message' => 'Callback berhasil diproses.',
            ], 200);
        } catch (Throwable $e) {
            Log::error('Gagal memproses callback Midtrans: ' . $e->getMessage());

            DB::table('payment_callbacks')->where('id', $callbackId)->update([
                'process_status' => 'failed',
                'error_message' => $e->getMessage(),
                'processed_at' => now(),
                'updated_at' => now(),
            ]);

            return response()->json([
                'message' => 'Gagal memproses callback: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Tanya status order langsung ke Midtrans. Mengembalikan data status
     * jika order ditemukan dan cocok, atau null jika tidak valid.
     */
    private function verifyWithMidtransStatusApi(string $orderCode, string $grossAmount, string $serverKey): ?array
    {
        try {
            $isProduction = (bool) config('services.midtrans.is_production', false);
            $baseUrl = $isProduction
                ? 'https://api.midtrans.com'
                : 'https://api.sandbox.midtrans.com';

            $response = Http::withBasicAuth($serverKey, '')
                ->acceptJson()
                ->timeout(15)
                ->get($baseUrl . '/v2/' . rawurlencode($orderCode) . '/status');

            if (! $response->ok()) {
                Log::warning('Midtrans Status API gagal', [
                    'order_id' => $orderCode,
                    'http_status' => $response->status(),
                ]);

                return null;
            }

            $data = $response->json();

            if (! is_array($data)) {
                return null;
            }

            // Status API membalas HTTP 200 dengan status_code 404 di body jika order tidak ada.
            if (! in_array((string) ($data['status_code'] ?? ''), ['200', '201'], true)) {
                Log::warning('Midtrans Status API: order tidak ditemukan/ditolak', [
                    'order_id' => $orderCode,
                    'status_code' => $data['status_code'] ?? null,
                    'status_message' => $data['status_message'] ?? null,
                ]);

                return null;
            }

            if (($data['order_id'] ?? '') !== $orderCode) {
                return null;
            }

            if (abs((float) ($data['gross_amount'] ?? 0) - (float) $grossAmount) > 0.001) {
                return null;
            }

            return $data;
        } catch (Throwable $e) {
            Log::error('Midtrans Status API error: ' . $e->getMessage());

            return null;
        }
    }
}