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

        $baseUrl = $isProduction
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';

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
                    'id' => 'TAX-' . $item->sku,
                    'price' => $taxPerUnit,
                    'quantity' => (int) $item->qty,
                    'name' => 'PPN ' . $item->sku,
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
                'name' => 'Order ' . $order->order_code,
            ]];
        }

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
            throw new RuntimeException('Gagal membuat transaksi Midtrans: ' . $response->body());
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
}