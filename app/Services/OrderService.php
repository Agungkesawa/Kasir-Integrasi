<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class OrderService
{
    public function __construct(private readonly LedgerService $ledgerService)
    {
    }

    /**
     * @param  array<int, array{product_id: int, qty: int}>  $items
     * @return array<string, mixed>
     */
    public function createOrder(string $paymentMethod, array $items): array
    {
        if (empty($items)) {
            throw new InvalidArgumentException('Daftar item pesanan tidak boleh kosong.');
        }

        return DB::transaction(function () use ($paymentMethod, $items) {
            $subtotal = 0.0;
            $taxAmount = 0.0;
            $totalAmount = 0.0;
            $preparedItems = [];

            foreach ($items as $item) {
                $qty = (int) ($item['qty'] ?? 0);
                if ($qty <= 0) {
                    throw new InvalidArgumentException('Jumlah (qty) produk minimal 1.');
                }

                $productId = (int) ($item['product_id'] ?? 0);
                $product = DB::table('products')
                    ->where('id', $productId)
                    ->where('is_active', true)
                    ->first();

                if (! $product) {
                    throw new InvalidArgumentException("Produk dengan ID {$productId} tidak ditemukan atau tidak aktif.");
                }

                $unitPrice = round((float) $product->price, 2);
                $lineSubtotal = round($unitPrice * $qty, 2);

                $isTaxable = (bool) $product->is_taxable;
                $taxRate = $isTaxable ? (float) $product->tax_rate : 0.0;
                $lineTax = $isTaxable ? round($lineSubtotal * ($taxRate / 100), 2) : 0.0;
                $lineTotal = round($lineSubtotal + $lineTax, 2);

                $subtotal = round($subtotal + $lineSubtotal, 2);
                $taxAmount = round($taxAmount + $lineTax, 2);
                $totalAmount = round($totalAmount + $lineTotal, 2);

                $preparedItems[] = [
                    'product_id' => $product->id,
                    'sku' => $product->sku,
                    'product_name' => $product->name,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'line_subtotal' => $lineSubtotal,
                    'line_tax' => $lineTax,
                    'line_total' => $lineTotal,
                ];
            }

            $now = now();
            $orderCode = 'ORD-' . $now->format('YmdHis') . '-' . strtoupper(Str::random(4));
            $isCash = $paymentMethod === 'cash';

            $orderStatus = $isCash ? 'paid' : 'pending';
            $paidAt = $isCash ? $now : null;

            $orderId = DB::table('orders')->insertGetId([
                'order_code' => $orderCode,
                'payment_method' => $paymentMethod,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'status' => $orderStatus,
                'paid_at' => $paidAt,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $orderItemsRows = array_map(fn ($row) => [
                'order_id' => $orderId,
                'product_id' => $row['product_id'],
                'qty' => $row['qty'],
                'unit_price' => $row['unit_price'],
                'line_subtotal' => $row['line_subtotal'],
                'line_tax' => $row['line_tax'],
                'line_total' => $row['line_total'],
                'created_at' => $now,
                'updated_at' => $now,
            ], $preparedItems);

            DB::table('order_items')->insert($orderItemsRows);

            $paymentTransactionId = DB::table('payment_transactions')->insertGetId([
                'order_id' => $orderId,
                'provider' => $isCash ? 'cash' : 'midtrans',
                'payment_type' => $paymentMethod,
                'external_reference' => $orderCode,
                'transaction_id' => $isCash ? 'CASH-' . $orderCode : null,
                'gross_amount' => $totalAmount,
                'status' => $isCash ? 'settlement' : 'pending',
                'payment_payload' => null,
                'settled_at' => $isCash ? $now : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            if ($isCash) {
                $order = DB::table('orders')->where('id', $orderId)->first();
                $this->ledgerService->recordPaidOrder($order, 'CASH-' . $orderCode, 'cash');
            }

            return [
                'order_id' => $orderId,
                'order_code' => $orderCode,
                'payment_method' => $paymentMethod,
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'status' => $orderStatus,
                'payment_transaction_id' => $paymentTransactionId,
                'items' => $preparedItems,
            ];
        });
    }
}
