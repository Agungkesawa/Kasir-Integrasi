<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MidtransService
{
    public function createTransaction(object $order): array
    {
        $isProduction = (bool) config('services.midtrans.is_production', false);
        $serverKey = (string) config('services.midtrans.server_key');

        if ($serverKey === '') {
            throw new RuntimeException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $grossAmount = (int) round((float) $order->total_amount);

        $items = DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('order_items.order_id', $order->id)
            ->select(
                'products.sku',
                'products.name',
                'order_items.qty',
                'order_items.unit_price',
                'order_items.line_tax'
            )
            ->get();

        $itemDetails = [];
        foreach ($items as $item) {
            $itemDetails[] = [
                'id' => (string) $item->sku,
                'price' => (int) round((float) $item->unit_price),
                'quantity' => (int) $item->qty,
                'name' => mb_substr((string) $item->name, 0, 50),
            ];

            $taxPerUnit = (int) round((float) $item->line_tax / max(1, (int) $item->qty));
            if ($taxPerUnit > 0) {
                $itemDetails[] = [
                    'id' => 'TAX-'.$item->sku,
                    'price' => $taxPerUnit,
                    'quantity' => (int) $item->qty,
                    'name' => 'PPN '.$item->sku,
                ];
            }
        }

        $sumItems = array_sum(array_map(
            fn ($row) => $row['price'] * $row['quantity'],
            $itemDetails
        ));

        if ($sumItems !== $grossAmount) {
            $itemDetails = [[
                'id' => $order->order_code,
                'price' => $grossAmount,
                'quantity' => 1,
                'name' => 'Order '.$order->order_code,
            ]];
        }

        if (($order->payment_method ?? 'qris') === 'qris') {
            return $this->createQrisCharge($order, $grossAmount, $itemDetails, $serverKey, $isProduction);
        }

        $baseUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

        $payload = [
            'transaction_details' => [
                'order_id' => $order->order_code,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($baseUrl, $payload);

        if ($response->failed()) {
            throw new RuntimeException('Gagal membuat transaksi Midtrans: '.$response->body());
        }

        $body = $response->json();

        DB::table('payment_transactions')
            ->where('order_id', $order->id)
            ->where('external_reference', $order->order_code)
            ->update([
                'provider' => 'midtrans',
                'gross_amount' => $grossAmount,
                'status' => 'pending',
                'payment_payload' => json_encode($body),
                'updated_at' => now(),
            ]);

        return [
            'order_code' => $order->order_code,
            'gross_amount' => $grossAmount,
            'snap_token' => $body['token'] ?? null,
            'redirect_url' => $body['redirect_url'] ?? null,
            'raw_response' => $body,
        ];
    }

    /**
     * Charge QRIS directly via Midtrans Core API so QR image URL and qr_string are returned.
     *
     * @param  array<int, array<string, mixed>>  $itemDetails
     * @return array<string, mixed>
     */
    private function createQrisCharge(
        object $order,
        int $grossAmount,
        array $itemDetails,
        string $serverKey,
        bool $isProduction
    ): array {
        $baseUrl = $isProduction
            ? 'https://api.midtrans.com/v2/charge'
            : 'https://api.sandbox.midtrans.com/v2/charge';

        $payload = [
            'payment_type' => 'qris',
            'transaction_details' => [
                'order_id' => $order->order_code,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
        ];

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->post($baseUrl, $payload);

        $body = $response->json();

        if ($response->failed() || (isset($body['status_code']) && ! in_array((string) $body['status_code'], ['200', '201'], true))) {
            throw new RuntimeException('Gagal membuat QRIS Midtrans: '.$response->body());
        }

        $qrCodeUrl = null;
        foreach ($body['actions'] ?? [] as $action) {
            if (($action['name'] ?? '') === 'generate-qr-code' && ! empty($action['url'])) {
                $qrCodeUrl = (string) $action['url'];
                break;
            }
        }

        DB::table('payment_transactions')
            ->where('order_id', $order->id)
            ->where('external_reference', $order->order_code)
            ->update([
                'provider' => 'midtrans',
                'transaction_id' => $body['transaction_id'] ?? null,
                'gross_amount' => $grossAmount,
                'status' => 'pending',
                'payment_payload' => json_encode($body),
                'updated_at' => now(),
            ]);

        return [
            'order_code' => $order->order_code,
            'gross_amount' => $grossAmount,
            'transaction_id' => $body['transaction_id'] ?? null,
            'qr_code_url' => $qrCodeUrl,
            'qr_string' => $body['qr_string'] ?? null,
            'actions' => $body['actions'] ?? [],
            'raw_response' => $body,
        ];
    }

    /**
     * Query Midtrans Status API for a pending non-cash order and sync local DB + ledger.
     */
    public function syncOrderStatus(object $order, LedgerService $ledgerService): object
    {
        if (($order->status ?? '') !== 'pending' || ($order->payment_method ?? '') === 'cash') {
            return $order;
        }

        $serverKey = (string) config('services.midtrans.server_key');
        if ($serverKey === '') {
            return $order;
        }

        $isProduction = (bool) config('services.midtrans.is_production', false);
        $baseUrl = $isProduction
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->timeout(10)
            ->get("{$baseUrl}/v2/{$order->order_code}/status");

        if ($response->failed()) {
            return $order;
        }

        $body = $response->json();
        $transactionStatus = (string) ($body['transaction_status'] ?? '');
        $fraudStatus = (string) ($body['fraud_status'] ?? 'accept');
        $transactionId = (string) ($body['transaction_id'] ?? '');
        $paymentType = (string) ($body['payment_type'] ?? '');

        $mappedPaymentStatus = match ($transactionStatus) {
            'settlement' => 'settlement',
            'capture' => $fraudStatus === 'accept' ? 'capture' : 'deny',
            'expire' => 'expire',
            'cancel' => 'cancel',
            'deny' => 'deny',
            default => 'pending',
        };

        if ($mappedPaymentStatus === 'pending') {
            return $order;
        }

        DB::transaction(function () use ($order, $ledgerService, $mappedPaymentStatus, $transactionId, $paymentType) {
            $freshOrder = DB::table('orders')->where('id', $order->id)->lockForUpdate()->first();
            if (! $freshOrder || $freshOrder->status !== 'pending') {
                return;
            }

            $isPaid = in_array($mappedPaymentStatus, ['settlement', 'capture'], true);

            $paymentTx = DB::table('payment_transactions')
                ->where('order_id', $freshOrder->id)
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            if ($paymentTx) {
                DB::table('payment_transactions')
                    ->where('id', $paymentTx->id)
                    ->update([
                        'payment_type' => $paymentType !== '' ? $paymentType : $paymentTx->payment_type,
                        'transaction_id' => $transactionId !== '' ? $transactionId : $paymentTx->transaction_id,
                        'status' => $mappedPaymentStatus,
                        'settled_at' => $isPaid ? ($paymentTx->settled_at ?? now()) : $paymentTx->settled_at,
                        'updated_at' => now(),
                    ]);
            }

            if ($isPaid) {
                DB::table('orders')
                    ->where('id', $freshOrder->id)
                    ->update([
                        'status' => 'paid',
                        'paid_at' => $freshOrder->paid_at ?? now(),
                        'updated_at' => now(),
                    ]);

                $refId = $transactionId !== '' ? $transactionId : $freshOrder->order_code;
                $ledgerService->recordPaidOrder(
                    $freshOrder,
                    $refId,
                    $freshOrder->payment_method === 'cash' ? 'cash' : 'qris'
                );
            } else {
                $orderStatus = $mappedPaymentStatus === 'expire' ? 'expired' : 'failed';
                DB::table('orders')
                    ->where('id', $freshOrder->id)
                    ->update([
                        'status' => $orderStatus,
                        'updated_at' => now(),
                    ]);
            }
        });

        return DB::table('orders')->where('id', $order->id)->first() ?? $order;
    }
}