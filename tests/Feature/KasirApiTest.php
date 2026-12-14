<?php

namespace Tests\Feature;

use Database\Seeders\InitialPosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KasirApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_product_without_sku_and_deactivate_it(): void
    {
        $createResponse = $this->postJson('/api/products', [
            'name' => 'Es Teh',
            'price' => 20000,
        ]);

        $createResponse->assertCreated()
            ->assertJsonPath('data.name', 'Es Teh');

        $productId = $createResponse->json('data.id');
        $sku = $createResponse->json('data.sku');

        $this->assertNotEmpty($sku);
        $this->assertStringStartsWith('PRD-ESTEH-', $sku);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->deleteJson("/api/products/{$productId}")
            ->assertOk();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_can_place_cash_order_and_generate_journal_and_reconciliation(): void
    {
        $this->seed(InitialPosSeeder::class);

        $product = $this->postJson('/api/products', [
            'name' => 'Kopi Susu',
            'price' => 15000,
        ])->assertCreated()->json('data');

        $orderResponse = $this->postJson('/api/orders', [
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $product['id'], 'qty' => 2],
            ],
        ]);

        $orderResponse->assertCreated()
            ->assertJsonPath('data.status', 'paid');

        $this->getJson('/api/journals')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->postJson('/api/reconciliations/generate', [
            'date' => now()->toDateString(),
        ])->assertOk();

        $this->getJson('/api/reconciliations?date='.now()->toDateString())
            ->assertOk()
            ->assertJsonPath('data.summary.reconciliation_date', now()->toDateString());
    }

    public function test_qris_order_uses_core_api_and_returns_qr_image_url_and_string(): void
    {
        config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
        config(['services.midtrans.is_production' => false]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'status_message' => 'QRIS transaction is created',
                'transaction_id' => 'tx-123',
                'order_id' => 'ORD-TEST',
                'gross_amount' => '16650.00',
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'qr_string' => '00020101021226620014COM.GO-JEK.WWW',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-123/qr-code',
                    ],
                ],
            ], 200),
        ]);

        $product = $this->postJson('/api/products', [
            'name' => 'Kopi Susu',
            'price' => 15000,
        ])->assertCreated()->json('data');

        $response = $this->postJson('/api/orders', [
            'payment_method' => 'qris',
            'items' => [
                ['product_id' => $product['id'], 'qty' => 1],
            ],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.payment_gateway.qr_code_url', 'https://api.sandbox.midtrans.com/v2/qris/tx-123/qr-code')
            ->assertJsonPath('data.payment_gateway.qr_string', '00020101021226620014COM.GO-JEK.WWW');
    }

    public function test_pending_qris_order_can_be_reopened_and_synced_to_paid_or_expired(): void
    {
        $this->seed(InitialPosSeeder::class);
        config(['services.midtrans.server_key' => 'SB-Mid-server-test']);
        config(['services.midtrans.is_production' => false]);

        Http::fake([
            'https://api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_id' => 'tx-resume-1',
                'order_id' => 'ORD-RESUME-1',
                'gross_amount' => '16650.00',
                'payment_type' => 'qris',
                'transaction_status' => 'pending',
                'qr_string' => 'QR-STRING-RESUME',
                'actions' => [
                    [
                        'name' => 'generate-qr-code',
                        'method' => 'GET',
                        'url' => 'https://api.sandbox.midtrans.com/v2/qris/tx-resume-1/qr-code',
                    ],
                ],
            ], 200),
            'https://api.sandbox.midtrans.com/v2/*/status' => Http::sequence()
                ->push([
                    'status_code' => '200',
                    'transaction_status' => 'settlement',
                    'transaction_id' => 'tx-resume-1',
                    'payment_type' => 'qris',
                ], 200)
                ->push([
                    'status_code' => '407',
                    'transaction_status' => 'expire',
                    'transaction_id' => 'tx-resume-2',
                    'payment_type' => 'qris',
                ], 200),
        ]);

        $product = $this->postJson('/api/products', [
            'name' => 'Kopi Susu',
            'price' => 15000,
        ])->assertCreated()->json('data');

        $order1 = $this->postJson('/api/orders', [
            'payment_method' => 'qris',
            'items' => [['product_id' => $product['id'], 'qty' => 1]],
        ])->assertCreated()->json('data');

        // Reopen without sync still returns stored QR info
        $this->getJson('/api/orders/'.$order1['order_id'])
            ->assertOk()
            ->assertJsonPath('data.order.status', 'pending')
            ->assertJsonPath('data.payment_gateway.qr_code_url', 'https://api.sandbox.midtrans.com/v2/qris/tx-resume-1/qr-code')
            ->assertJsonPath('data.payment_gateway.qr_string', 'QR-STRING-RESUME');

        // Sync marks paid and posts journal entry
        $this->getJson('/api/orders/'.$order1['order_id'].'?sync=1')
            ->assertOk()
            ->assertJsonPath('data.order.status', 'paid');

        $this->getJson('/api/journals')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        // Second order synced as expired
        $order2 = $this->postJson('/api/orders', [
            'payment_method' => 'qris',
            'items' => [['product_id' => $product['id'], 'qty' => 1]],
        ])->assertCreated()->json('data');

        $this->getJson('/api/orders/'.$order2['order_id'].'?sync=1')
            ->assertOk()
            ->assertJsonPath('data.order.status', 'expired');
    }
}