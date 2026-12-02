<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class RackLabelSyncService
{
    /**
     * Sinkronisasi data satu rak ke database iseki_label (tabel rack_part_lists).
     * Aturan:
     * - Jika rack_no sudah ada: hanya update item_code dan part_name (type_tractor & detail lain tetap ikut iseki_label).
     * - Jika rack_no belum ada: insert baris baru.
     * - Data di iseki_label tidak pernah dihapus jika tidak ada di scan.
     */
    public function syncRack(string $codeRack, string $codeItem, string $nameItem): string
    {
        $codeRack = trim($codeRack);
        if ($codeRack === '') {
            return 'skipped';
        }

        try {
            $labelDb = DB::connection('label');
            $existing = $labelDb->table('rack_part_lists')
                ->where('rack_no', $codeRack)
                ->first(['id', 'item_code', 'part_name']);

            $now = Carbon::now()->format('Y-m-d H:i:s');

            if ($existing) {
                if ($existing->item_code !== $codeItem || $existing->part_name !== $nameItem) {
                    $labelDb->table('rack_part_lists')
                        ->where('id', $existing->id)
                        ->update([
                            'item_code' => $codeItem,
                            'part_name' => $nameItem,
                            'updated_at' => $now,
                        ]);

                    return 'updated';
                }

                return 'unchanged';
            }

            $labelDb->table('rack_part_lists')->insert([
                'rack_no' => $codeRack,
                'item_code' => $codeItem,
                'part_name' => $nameItem,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            return 'inserted';
        } catch (\Throwable $e) {
            Log::error('Gagal sinkronisasi rak ke iseki_label: ' . $e->getMessage(), [
                'code_rack' => $codeRack,
            ]);

            return 'failed';
        }
    }
}
