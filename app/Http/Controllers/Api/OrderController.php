<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LedgerService;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly MidtransService $midtransService,
        private readonly LedgerService $ledgerService
    ) {
    }

    public function index()
    {
        $orders = DB::table('orders')->orderByDesc('id')->get();

        return response()->json([
            'data' => $orders,
        ]);
    }

    public function show(int $id)
    {
        $order = DB::table('orders')->where('id', $id)->first();
        if (! $order) {
            return response()->json(['message' => 'Order tidak ditemukan.'], 404);
        }

        $items = DB::table('order_items')
            ->join('products', 'products.id', '=', 'order_items.product_id')
            ->where('order_items.order_id', $id)
            ->select(
                'order_items.*',
                'products.sku',
                'products.name as product_name'
            )
            ->get();

        $payment = DB::table('payment_transactions')
            ->where('order_id', $id)
            ->orderByDesc('id')
            ->first();

        return response()->json([
            'data' => [
                'order' => $order,
                'items' => $items,
                'payment_transaction' => $payment,
                'payment_gateway' => Cache::get('qris_' . $id),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'payment_method' => ['required', 'in:qris,va,ewallet,cash'],
            'auto_settle' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->orderService->createOrder(
                $validated['payment_method'],
                $validated['items']
            );

            $order = DB::table('orders')->where('id', $result['order_id'])->first();
            $autoSettle = (bool) ($validated['auto_settle'] ?? false);
            $paymentGateway = null;

            if ($validated['payment_method'] !== 'cash') {
                if ($autoSettle && app()->isLocal()) {
                    DB::transaction(function () use ($order, $validated) {
                        DB::table('orders')
                            ->where('id', $order->id)
                            ->update([
                                'status' => 'paid',
                                'updated_at' => now(),
                            ]);

                        DB::table('payment_transactions')
                            ->where('order_id', $order->id)
                            ->update([
                                'status' => 'settlement',
                                'settled_at' => now(),
                                'updated_at' => now(),
                            ]);

                        $referenceId = 'AUTO-SETTLE-' . ($order->order_code ?? $order->id);

                        $this->ledgerService->recordPaidOrder(
                            $order,
                            $referenceId,
                            $validated['payment_method']
                        );
                    });

                    $paymentGateway = [
                        'mode' => 'auto_settle_local',
                        'transaction_status' => 'settlement',
                    ];
                } else {
                    $paymentGateway = $this->midtransService->createTransaction($order);

                    // Simpan data QR agar bisa ditampilkan lagi dari riwayat transaksi
                    Cache::put(
                        'qris_' . $order->id,
                        json_decode(json_encode($paymentGateway), true),
                        now()->addDay()
                    );
                }
            }

            $freshOrder = DB::table('orders')->where('id', $result['order_id'])->first();

            return response()->json([
                'message' => 'Order berhasil dibuat.',
                'data' => [
                    ...$result,
                    'status' => $freshOrder->status ?? ($result['status'] ?? null),
                    'payment_gateway' => $paymentGateway,
                ],
            ], 201);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        } catch (Throwable $e) {
            return response()->json([
                'message' => 'Gagal memproses transaksi Midtrans: ' . $e->getMessage(),
            ], 500);
        }
    }
}