<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReconciliationService
{
    /**
     * @return array<string, mixed>
     */
    public function generateForDate(string $date): array
    {
        $targetDate = Carbon::parse($date)->toDateString();

        return DB::transaction(function () use ($targetDate) {
            // Ambil transaksi pembayaran pada tanggal target (settlement/capture untuk gateway/qris, paid/settlement untuk cash)
            $txRows = DB::table('payment_transactions')
                ->join('orders', 'orders.id', '=', 'payment_transactions.order_id')
                ->whereDate('payment_transactions.created_at', $targetDate)
                ->whereIn('payment_transactions.status', ['settlement', 'capture'])
                ->select(
                    'orders.id as order_id',
                    'orders.order_code',
                    'orders.payment_method',
                    'payment_transactions.external_reference',
                    'payment_transactions.gross_amount'
                )
                ->get()
                ->keyBy('order_id');

            // Ambil jurnal buku besar pada tanggal target
            $journalRows = DB::table('journal_entries')
                ->join('orders', 'orders.id', '=', 'journal_entries.order_id')
                ->whereDate('journal_entries.entry_date', $targetDate)
                ->whereNotNull('journal_entries.order_id')
                ->select(
                    'journal_entries.order_id',
                    'journal_entries.payment_method',
                    'journal_entries.reference_id',
                    'journal_entries.total_debit',
                    'orders.order_code'
                )
                ->get()
                ->keyBy('order_id');

            $allOrderIds = $txRows->keys()->merge($journalRows->keys())->unique();

            $gatewayTotal = 0.0;
            $ledgerTotal = 0.0;
            $cashTotal = 0.0;
            $qrisTotal = 0.0;
            $matchedCount = 0;
            $mismatchedCount = 0;
            $items = [];

            foreach ($allOrderIds as $orderId) {
                $tx = $txRows->get($orderId);
                $jrn = $journalRows->get($orderId);

                $method = $jrn->payment_method ?? $tx->payment_method ?? 'qris';
                $orderCode = $tx->order_code ?? $jrn->order_code ?? ('ORDER-' . $orderId);
                $extRef = $tx->external_reference ?? $jrn->reference_id ?? null;

                $txAmount = $tx ? round((float) $tx->gross_amount, 2) : 0.0;
                $ledgerAmount = $jrn ? round((float) $jrn->total_debit, 2) : 0.0;
                $diff = round($txAmount - $ledgerAmount, 2);

                $gatewayTotal = round($gatewayTotal + $txAmount, 2);
                $ledgerTotal = round($ledgerTotal + $ledgerAmount, 2);

                if ($method === 'cash') {
                    $cashTotal = round($cashTotal + $ledgerAmount, 2);
                } else {
                    $qrisTotal = round($qrisTotal + $txAmount, 2);
                }

                if (! $tx && $jrn) {
                    $matchStatus = 'missing_in_gateway';
                    $mismatchedCount++;
                } elseif ($tx && ! $jrn) {
                    $matchStatus = 'missing_in_ledger';
                    $mismatchedCount++;
                } elseif (abs($diff) > 0.01) {
                    $matchStatus = 'amount_mismatch';
                    $mismatchedCount++;
                } else {
                    $matchStatus = 'matched';
                    $matchedCount++;
                }

                $items[] = [
                    'order_code' => $orderCode,
                    'external_reference' => $extRef,
                    'payment_method' => $method,
                    'gateway_amount' => $txAmount,
                    'ledger_amount' => $ledgerAmount,
                    'diff_amount' => $diff,
                    'match_status' => $matchStatus,
                    'notes' => $matchStatus === 'matched'
                        ? 'Cocok (' . strtoupper($method) . ')'
                        : 'Perlu cek status: ' . $matchStatus,
                ];
            }

            $differenceTotal = round($gatewayTotal - $ledgerTotal, 2);
            $status = $mismatchedCount === 0 && abs($differenceTotal) <= 0.01
                ? 'balanced'
                : 'mismatched';

            $now = now();
            $existing = DB::table('daily_reconciliations')
                ->where('reconciliation_date', $targetDate)
                ->first();

            $payloadHeader = [
                'gateway_total_amount' => $gatewayTotal,
                'ledger_total_amount' => $ledgerTotal,
                'cash_total_amount' => $cashTotal,
                'qris_total_amount' => $qrisTotal,
                'difference_amount' => $differenceTotal,
                'matched_count' => $matchedCount,
                'mismatched_count' => $mismatchedCount,
                'pending_count' => 0,
                'status' => $status,
                'generated_at' => $now,
                'updated_at' => $now,
            ];

            if ($existing) {
                $reconciliationId = $existing->id;
                DB::table('daily_reconciliations')
                    ->where('id', $reconciliationId)
                    ->update($payloadHeader);

                DB::table('reconciliation_items')
                    ->where('daily_reconciliation_id', $reconciliationId)
                    ->delete();
            } else {
                $reconciliationId = DB::table('daily_reconciliations')->insertGetId([
                    'reconciliation_date' => $targetDate,
                    ...$payloadHeader,
                    'created_at' => $now,
                ]);
            }

            if (! empty($items)) {
                $rows = array_map(fn ($item) => [
                    'daily_reconciliation_id' => $reconciliationId,
                    ...$item,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $items);

                DB::table('reconciliation_items')->insert($rows);
            }

            return [
                'reconciliation_id' => $reconciliationId,
                'reconciliation_date' => $targetDate,
                'status' => $status,
                'cash_total_amount' => $cashTotal,
                'qris_total_amount' => $qrisTotal,
                'gateway_total_amount' => $gatewayTotal,
                'ledger_total_amount' => $ledgerTotal,
                'difference_amount' => $differenceTotal,
                'matched_count' => $matchedCount,
                'mismatched_count' => $mismatchedCount,
                'items' => $items,
            ];
        });
    }
}
