<?php

namespace App\Http\Controllers\Helper;

use App\Models\Check;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Helper untuk memetakan area member ke zona rak pada database label
 * (iseki_label.rack_part_lists) dan menghitung part yang belum di-check
 * otomatis pada suatu tanggal.
 *
 * Mapping yang disepakati:
 *   BARAT    -> W
 *   TENGAH   -> M
 *   TIMUR    -> E
 *   PAINTING -> P
 */
class AreaRackHelper
{
    public const AREA_ZONES = [
        'BARAT'    => ['W'],
        'TENGAH'   => ['M'],
        'TIMUR'    => ['E'],
        'PAINTING' => ['P'],
    ];

    /**
     * Daftar area yang didukung.
     */
    public static function areaOptions(): array
    {
        return array_keys(self::AREA_ZONES);
    }

    public static function isValidArea(?string $area): bool
    {
        return $area !== null && array_key_exists($area, self::AREA_ZONES);
    }

    /**
     * Tentukan area dari satu kode zona rak (contoh: "W19", "GR", "M85", "E1", "P").
     */
    public static function areaFromZone(string $zone): ?string
    {
        $zone = strtoupper(trim($zone));
        if ($zone === '') {
            return null;
        }

        if ($zone[0] === 'W') {
            return 'BARAT';
        }
        if ($zone[0] === 'M') {
            return 'TENGAH';
        }
        if ($zone[0] === 'E') {
            return 'TIMUR';
        }
        if ($zone[0] === 'P') {
            return 'PAINTING';
        }

        return null;
    }

    /**
     * Parse kolom rack (JSON array, mis. ["W9","E10"]) menjadi daftar area unik.
     * Satu part multi-zona akan masuk ke semua area terkait.
     */
    public static function areasFromRack($rawRack): array
    {
        if (empty($rawRack)) {
            return [];
        }

        $zones = json_decode($rawRack, true);
        if (! is_array($zones)) {
            $zones = [trim((string) $rawRack, '[]"\' ')];
        }

        $areas = [];
        foreach ($zones as $zone) {
            $area = self::areaFromZone((string) $zone);
            if ($area !== null) {
                $areas[$area] = true;
            }
        }

        return array_keys($areas);
    }

    /**
     * Format nilai JSON array (rack / cell) menjadi teks yang rapi.
     */
    public static function formatField($raw): string
    {
        if (empty($raw)) {
            return '';
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return implode(', ', array_filter(array_map('trim', $decoded)));
        }

        return trim((string) $raw, '[]"\' ');
    }

    /**
     * Ambil semua part dari database label, dikelompokkan per area.
     * Part multi-zona dimasukkan ke semua area yang tercantum.
     *
     * @return array<string, array<int, array{rack_no:string,item_code:string,part_name:string,cell:string,zones:string}>>
     */
    public static function partsByArea(): array
    {
        $rows = DB::connection('label')
            ->table('rack_part_lists')
            ->select('rack_no', 'rack', 'cell', 'item_code', 'part_name')
            ->whereNotNull('rack')
            ->get();

        $result = array_fill_keys(self::areaOptions(), []);

        foreach ($rows as $row) {
            $areas = self::areasFromRack($row->rack);
            if (empty($areas)) {
                continue;
            }

            $item = [
                'rack_no'   => (string) $row->rack_no,
                'item_code' => (string) ($row->item_code ?? ''),
                'part_name' => trim((string) ($row->part_name ?? '')),
                'cell'      => self::formatField($row->cell),
                'zones'     => self::formatField($row->rack),
            ];

            foreach ($areas as $area) {
                $result[$area][] = $item;
            }
        }

        foreach ($result as $area => $items) {
            usort($items, fn ($a, $b) => strcmp($a['rack_no'], $b['rack_no']));
            $result[$area] = $items;
        }

        return $result;
    }

    /**
     * Rack yang sudah di-check OTOMATIS pada tanggal tertentu.
     * Hanya Auto_Check = 1 (hasil scan) yang dihitung.
     *
     * @return array<string,bool> set Code_Rack => true
     */
    public static function checkedRackSet(Carbon $date): array
    {
        $codes = Check::where('Auto_Check', 1)
            ->whereDate('Time_Check', $date->toDateString())
            ->distinct()
            ->pluck('Code_Rack')
            ->all();

        $set = [];
        foreach ($codes as $code) {
            $set[strtoupper(trim((string) $code))] = true;
        }

        return $set;
    }

    /**
     * Daftar part pada satu area beserta status check-nya, difilter sesuai status.
     *
     * @param  string  $status  all | checked | unchecked
     */
    public static function itemsForArea(string $area, array $partsByArea, array $checkedSet, string $status = 'unchecked'): array
    {
        $items = $partsByArea[$area] ?? [];
        $result = [];

        foreach ($items as $item) {
            $isChecked = isset($checkedSet[strtoupper($item['rack_no'])]);

            if ($status === 'checked' && ! $isChecked) {
                continue;
            }
            if ($status === 'unchecked' && $isChecked) {
                continue;
            }

            $item['checked'] = $isChecked;
            $result[] = $item;
        }

        return $result;
    }

    /**
     * Daftar part pada satu area yang belum di-check otomatis.
     */
    public static function uncheckedItems(string $area, array $partsByArea, array $checkedSet): array
    {
        return self::itemsForArea($area, $partsByArea, $checkedSet, 'unchecked');
    }

    /**
     * Ringkasan total / sudah / belum per area untuk tanggal tertentu.
     *
     * @return array<string, array{total:int,checked:int,unchecked:int}>
     */
    public static function summaryPerArea(array $partsByArea, array $checkedSet): array
    {
        $summary = [];

        foreach (self::areaOptions() as $area) {
            $items = $partsByArea[$area] ?? [];
            $total = count($items);
            $checked = 0;

            foreach ($items as $item) {
                if (isset($checkedSet[strtoupper($item['rack_no'])])) {
                    $checked++;
                }
            }

            $summary[$area] = [
                'total'     => $total,
                'checked'   => $checked,
                'unchecked' => $total - $checked,
            ];
        }

        return $summary;
    }

    /**
     * Daftar kemungkinan Area_Request yang termasuk ke dalam satu kode location (M, W, E, I, P, GR).
     */
    public static function areaNamesForLocation(string $location): array
    {
        $loc = strtoupper(trim($location));
        $map = [
            'M'  => ['sub_assy', 'main_line', 'm', 'm - tengah', 'tengah'],
            'W'  => ['transmisi', 'front_axle', 'sub_engine', 'w', 'w - barat', 'barat'],
            'E'  => ['mowcol', 'e', 'e - timur', 'timur'],
            'I'  => ['inspeksi', 'i', 'i - inspeksi'],
            'P'  => ['painting', 'p', 'p - painting', 'line a', 'line b', 'line_a', 'line_b'],
            'GR' => ['gr', 'gr - gear', 'gear'],
        ];

        return $map[$loc] ?? [strtolower($loc)];
    }

    /**
     * Petakan string Area_Request ke kode location (M, W, E, I, P, GR).
     */
    public static function locationFromAreaName(?string $areaName): ?string
    {
        $lower = strtolower(trim((string) $areaName));
        if ($lower === '') {
            return null;
        }

        foreach (['M', 'W', 'E', 'I', 'P', 'GR'] as $loc) {
            if (in_array($lower, self::areaNamesForLocation($loc), true)) {
                return $loc;
            }
        }

        if (preg_match('/^(GR|M|W|E|I|P)\s*-/i', trim((string) $areaName), $m)) {
            return strtoupper($m[1]);
        }

        return null;
    }

    /**
     * Cari request aktif (belum Done) untuk Code_Rack pada kode location tertentu (M, W, E, I, P, GR).
     * Request lama (Area_Request tidak terstruktur) dianggap mencakup semua area Code_Rack tsb di rack_part_stocks.
     */
    public static function findActiveRequestForLocation(string $codeRack, ?string $locPrefix)
    {
        $activeRequests = \App\Models\Request::where('Code_Rack', $codeRack)
            ->where(function ($q) {
                $q->where('Status_Request', '!=', 'Done')
                    ->orWhereNull('Status_Request');
            })
            ->with('member')
            ->orderBy('Id_Request', 'desc')
            ->get();

        if ($activeRequests->isEmpty()) {
            return null;
        }

        if (! $locPrefix) {
            $distinctLocs = \App\Models\RackPartStock::where('rack_no', $codeRack)
                ->pluck('rack')
                ->map(function ($r) {
                    $u = strtoupper(trim((string) $r));
                    return str_starts_with($u, 'GR') ? 'GR' : ($u !== '' ? $u[0] : '');
                })
                ->filter()
                ->unique()
                ->count();
            if ($distinctLocs > 1 && $activeRequests->count() < $distinctLocs) {
                return null;
            }
            return $activeRequests->first();
        }

        $stockLocations = null;

        foreach ($activeRequests as $req) {
            $reqLoc = self::locationFromAreaName($req->Area_Request);
            if ($reqLoc !== null) {
                if ($reqLoc === $locPrefix) {
                    return $req;
                }
                continue;
            }

            // Request lama: cek di rack_part_stocks apakah Code_Rack ada di locPrefix
            if ($stockLocations === null) {
                $stockLocations = \App\Models\RackPartStock::where('rack_no', $codeRack)
                    ->pluck('rack')
                    ->map(function ($r) {
                        $u = strtoupper(trim((string) $r));
                        return str_starts_with($u, 'GR') ? 'GR' : ($u !== '' ? $u[0] : '');
                    })
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();
            }

            if (empty($stockLocations) || in_array($locPrefix, $stockLocations, true)) {
                return $req;
            }
        }

        return null;
    }

    /**
     * Ambil daftar prefix area aktif dari pengaturan rack_stock_active_areas (app_settings).
     *
     * @return array<int, string>
     */
    public static function getActiveRackStockAreas(): array
    {
        try {
            $row = DB::table('app_settings')->where('key', 'rack_stock_active_areas')->first();
            if ($row) {
                $decoded = json_decode($row->value, true);
                if (is_array($decoded)) {
                    return array_values(array_map('strtoupper', $decoded));
                }
            }
        } catch (\Throwable $e) {
            // fallback empty
        }

        return [];
    }

    /**
     * Cek apakah lokasi rak (mis. "M37", "W46", "GR1") termasuk dalam area aktif rack stock.
     */
    public static function isRackStockAreaActive(?string $rackLocation, ?array $activeAreas = null): bool
    {
        $upper = strtoupper(trim((string) $rackLocation));
        if ($upper === '') {
            return false;
        }

        $prefix = str_starts_with($upper, 'GR') ? 'GR' : $upper[0];
        $areas = $activeAreas ?? self::getActiveRackStockAreas();

        return in_array($prefix, $areas, true);
    }
}
