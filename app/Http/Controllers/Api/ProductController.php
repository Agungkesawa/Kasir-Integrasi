<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index()
    {
        $products = DB::table('products')->orderBy('id')->get();

        return response()->json([
            'data' => $products,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:150'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_taxable' => ['boolean'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['boolean'],
        ]);

        $isTaxable = $validated['is_taxable'] ?? true;
        $taxRate = $isTaxable ? ($validated['tax_rate'] ?? 11.00) : 0.00;

        $id = DB::table('products')->insertGetId([
            'sku' => strtoupper(trim($validated['sku'])),
            'name' => trim($validated['name']),
            'price' => round((float) $validated['price'], 2),
            'is_taxable' => $isTaxable,
            'tax_rate' => round((float) $taxRate, 2),
            'is_active' => $validated['is_active'] ?? true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $product = DB::table('products')->where('id', $id)->first();

        return response()->json([
            'message' => 'Produk berhasil ditambahkan.',
            'data' => $product,
        ], 201);
    }

    public function update(Request $request, int $id)
    {
        $existing = DB::table('products')->where('id', $id)->first();
        if (! $existing) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        $validated = $request->validate([
            'sku' => ['sometimes', 'required', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($id)],
            'name' => ['sometimes', 'required', 'string', 'max:150'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'is_taxable' => ['sometimes', 'boolean'],
            'tax_rate' => ['sometimes', 'nullable', 'numeric', 'min:0', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $isTaxable = array_key_exists('is_taxable', $validated)
            ? (bool) $validated['is_taxable']
            : (bool) $existing->is_taxable;

        $taxRate = $isTaxable
            ? (float) ($validated['tax_rate'] ?? $existing->tax_rate)
            : 0.00;

        DB::table('products')->where('id', $id)->update([
            'sku' => isset($validated['sku']) ? strtoupper(trim($validated['sku'])) : $existing->sku,
            'name' => isset($validated['name']) ? trim($validated['name']) : $existing->name,
            'price' => isset($validated['price']) ? round((float) $validated['price'], 2) : $existing->price,
            'is_taxable' => $isTaxable,
            'tax_rate' => round($taxRate, 2),
            'is_active' => $validated['is_active'] ?? $existing->is_active,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Produk berhasil diperbarui.',
            'data' => DB::table('products')->where('id', $id)->first(),
        ]);
    }

    public function destroy(int $id)
    {
        $existing = DB::table('products')->where('id', $id)->first();
        if (! $existing) {
            return response()->json(['message' => 'Produk tidak ditemukan.'], 404);
        }

        // Nonaktifkan saja agar riwayat order_items tetap aman
        DB::table('products')->where('id', $id)->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);

        return response()->json([
            'message' => 'Produk dinonaktifkan.',
        ]);
    }
}