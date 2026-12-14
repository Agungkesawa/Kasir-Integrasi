<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class LedgerService
{
    public function recordPaidOrder(object $order, string $referenceId, string $paymentMethod = 'qris'): void
    {
        $alreadyPosted = DB::table('journal_entries')
            ->where('order_id', $order->id)
            ->exists();

        if ($alreadyPosted) {
            return;
        }

        $method = $paymentMethod === 'cash' ? 'cash' : 'qris';

        // 1101 = Kas Tunai (cash), 1102 = Kas/Saldo Midtrans QRIS (qris)
        $debitAccountCode = $method === 'cash' ? '1101' : '1102';

        $debitAccount = DB::table('accounts')->where('code', $debitAccountCode)->first();
        $revenueAccount = DB::table('accounts')->where('code', '4101')->first();
        $taxAccount = DB::table('accounts')->where('code', '2105')->first();

        if (! $debitAccount || ! $revenueAccount) {
            throw new RuntimeException("Akun buku besar {$debitAccountCode} atau 4101 belum tersedia.");
        }

        $subtotal = round((float) $order->subtotal, 2);
        $taxAmount = round((float) $order->tax_amount, 2);
        $totalAmount = round((float) $order->total_amount, 2);

        $lines = [
            [
                'account_id' => $debitAccount->id,
                'debit' => $totalAmount,
                'credit' => 0.00,
                'memo' => strtoupper($method) . ' pembayaran ' . $order->order_code,
            ],
            [
                'account_id' => $revenueAccount->id,
                'debit' => 0.00,
                'credit' => $subtotal,
                'memo' => 'Pendapatan penjualan (' . strtoupper($method) . ') ' . $order->order_code,
            ],
        ];

        if ($taxAmount > 0) {
            if (! $taxAccount) {
                throw new RuntimeException('Akun utang pajak 2105 belum tersedia.');
            }

            $lines[] = [
                'account_id' => $taxAccount->id,
                'debit' => 0.00,
                'credit' => $taxAmount,
                'memo' => 'Utang pajak PPN (' . strtoupper($method) . ') ' . $order->order_code,
            ];
        }

        $totalDebit = round(array_sum(array_column($lines, 'debit')), 2);
        $totalCredit = round(array_sum(array_column($lines, 'credit')), 2);

        if ($totalDebit !== $totalCredit) {
            throw new RuntimeException('Jurnal tidak seimbang (debit != kredit).');
        }

        $entryId = DB::table('journal_entries')->insertGetId([
            'entry_number' => 'JRN-' . now()->format('YmdHis') . '-' . $order->id,
            'order_id' => $order->id,
            'payment_method' => $method,
            'reference_type' => $method === 'cash' ? 'cash_payment' : 'midtrans_payment',
            'reference_id' => $referenceId,
            'entry_date' => now()->toDateString(),
            'description' => 'Pencatatan otomatis pembayaran ' . strtoupper($method) . ' ' . $order->order_code,
            'total_debit' => $totalDebit,
            'total_credit' => $totalCredit,
            'posted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach ($lines as $line) {
            DB::table('journal_lines')->insert([
                'journal_entry_id' => $entryId,
                'account_id' => $line['account_id'],
                'debit' => $line['debit'],
                'credit' => $line['credit'],
                'memo' => $line['memo'],
                'created_at' => now(),
                'updated_at' => $line['updated_at'] ?? now(),
            ]);
        }
    }
}
