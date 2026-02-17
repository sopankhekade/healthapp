<?php

namespace App\Modules\Admin\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Parse CSV: pharmacy_id, product_id or sku, batch_no, expiry_date, qty, mrp, sale_price
 * Create or update pharmacy_inventory_batches.
 */
class InventoryUploadService
{
    public function processCsv(UploadedFile $file, int $pharmacyId): array
    {
        $path = $file->getRealPath();
        $rows = array_map('str_getcsv', file($path));
        if (empty($rows)) {
            throw ValidationException::withMessages(['file' => 'CSV is empty']);
        }
        $header = array_map('trim', $rows[0]);
        $created = 0;
        $updated = 0;
        $errors = [];
        $productIdBySku = $this->productIdsBySku();

        for ($i = 1; $i < count($rows); $i++) {
            $row = array_combine($header, array_map('trim', $rows[$i]));
            if (! $row) {
                continue;
            }
            $productId = isset($row['product_id']) ? (int) $row['product_id'] : ($productIdBySku[$row['sku'] ?? ''] ?? null);
            if (! $productId) {
                $errors[] = "Row " . ($i + 1) . ": product_id or sku not found";
                continue;
            }
            $batchNo = $row['batch_no'] ?? '';
            $expiryDate = $row['expiry_date'] ?? null;
            $qty = (int) ($row['qty'] ?? 0);
            $mrp = (float) ($row['mrp'] ?? 0);
            $salePrice = (float) ($row['sale_price'] ?? 0);
            if (! $batchNo || ! $expiryDate) {
                $errors[] = "Row " . ($i + 1) . ": batch_no and expiry_date required";
                continue;
            }
            $existing = DB::table('pharmacy_inventory_batches')
                ->where('pharmacy_id', $pharmacyId)
                ->where('product_id', $productId)
                ->where('batch_no', $batchNo)
                ->whereNull('deleted_at')
                ->first();
            if ($existing) {
                DB::table('pharmacy_inventory_batches')->where('id', $existing->id)->update([
                    'expiry_date' => $expiryDate,
                    'qty' => $qty,
                    'mrp' => $mrp,
                    'sale_price' => $salePrice,
                    'updated_at' => now(),
                ]);
                $updated++;
            } else {
                DB::table('pharmacy_inventory_batches')->insert([
                    'pharmacy_id' => $pharmacyId,
                    'product_id' => $productId,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiryDate,
                    'qty' => $qty,
                    'mrp' => $mrp,
                    'sale_price' => $salePrice,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $created++;
            }
        }
        return ['created' => $created, 'updated' => $updated, 'errors' => $errors];
    }

    private function productIdsBySku(): array
    {
        return DB::table('products')->whereNull('deleted_at')->pluck('id', 'sku')->all();
    }
}
