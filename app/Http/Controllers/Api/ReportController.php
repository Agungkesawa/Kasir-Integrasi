<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReconciliationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct(private readonly ReconciliationService $reconciliationService)
    {
    }

    public function journals(Request $request)
    {
        $query = DB::table('journal_entries')
            ->leftJoin('orders', 'orders.id', '=', 'journal_entries.order_id')
            ->select(
                'journal_entries.*',
                'orders.order_code'
            )
            ->orderByDesc('journal_entries.id');

        if ($request->filled('date')) {
            $query->whereDate('journal_entries.entry_date', $request->string('date'));
        }

        if ($request->filled('payment_method')) {
            $query->where('journal_entries.payment_method', $request->string('payment_method'));
        }

        $entries = $query->get();
        $entryIds = $entries->pluck('id');

        $linesByEntry = DB::table('journal_lines')
            ->join('accounts', 'accounts.id', '=', 'journal_lines.account_id')
            ->whereIn('journal_lines.journal_entry_id', $entryIds)
            ->select(
                'journal_lines.*',
                'accounts.code as account_code',
                'accounts.name as account_name',
                'accounts.account_type'
            )
            ->get()
            ->groupBy('journal_entry_id');

        $data = $entries->map(function ($entry) use ($linesByEntry) {
            return [
                ...((array) $entry),
                'lines' => $linesByEntry->get($entry->id, collect())->values(),
            ];
        });

        return response()->json([
            'data' => $data,
        ]);
    }

    public function reconciliationShow(Request $request)
    {
        $date = $request->input('date', now()->toDateString());

        $summary = DB::table('daily_reconciliations')
            ->where('reconciliation_date', $date)
            ->first();

        $items = collect();
        if ($summary) {
            $items = DB::table('reconciliation_items')
                ->where('daily_reconciliation_id', $summary->id)
                ->orderBy('id')
                ->get();
        }

        return response()->json([
            'data' => [
                'date' => $date,
                'summary' => $summary,
                'items' => $items,
            ],
        ]);
    }

    public function reconciliationGenerate(Request $request)
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = $validated['date'] ?? now()->toDateString();
        $result = $this->reconciliationService->generateForDate($date);

        return response()->json([
            'message' => 'Rekonsiliasi harian berhasil di-generate.',
            'data' => $result,
        ]);
    }
}
