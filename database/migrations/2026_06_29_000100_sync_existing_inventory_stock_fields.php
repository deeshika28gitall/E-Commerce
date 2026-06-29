<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('product_variants')
                ->update([
                    'is_out_of_stock' => DB::raw('CASE WHEN stock_quantity <= 0 THEN 1 ELSE 0 END'),
                ]);

            $variantTotals = DB::table('product_variants')
                ->select('product_id', DB::raw('COALESCE(SUM(stock_quantity), 0) as total_stock'))
                ->where('is_active', true)
                ->groupBy('product_id')
                ->get();

            foreach ($variantTotals as $row) {
                DB::table('products')
                    ->where('id', $row->product_id)
                    ->update([
                        'stock' => (int) $row->total_stock,
                        'stock_quantity' => (int) $row->total_stock,
                        'is_out_of_stock' => ((int) $row->total_stock) <= 0,
                    ]);
            }

            DB::table('products')
                ->whereNotExists(function ($query): void {
                    $query->select(DB::raw(1))
                        ->from('product_variants')
                        ->whereColumn('product_variants.product_id', 'products.id');
                })
                ->where('stock', '>', 0)
                ->where('stock_quantity', '<=', 0)
                ->update([
                    'stock_quantity' => DB::raw('stock'),
                    'is_out_of_stock' => 0,
                ]);
        });
    }

    public function down(): void
    {
        // Data synchronization only; no destructive rollback.
    }
};
