<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RackPartList;
use App\Models\RackPartStock;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Yajra\DataTables\Facades\DataTables;

class RackPartStockController extends Controller
{
    public function index()
    {
        $minPercent = 30;
        $activeAreas = [];
        $thresholdRules = [];
        try {
            $row = \Illuminate\Support\Facades\DB::table('app_settings')->where('key', 'rack_stock_min_percent')->first();
            if ($row) {
                $minPercent = (int) $row->value;
            }
            $areaRow = \Illuminate\Support\Facades\DB::table('app_settings')->where('key', 'rack_stock_active_areas')->first();
            if ($areaRow) {
                $decoded = json_decode($areaRow->value, true);
                if (is_array($decoded)) {
                    $activeAreas = $decoded;
                }
            }
            $rulesRow = \Illuminate\Support\Facades\DB::table('app_settings')->where('key', 'rack_stock_threshold_rules')->first();
            if ($rulesRow) {
                $decodedRules = json_decode($rulesRow->value, true);
                if (is_array($decodedRules)) {
                    $thresholdRules = $decodedRules;
                }
            }
        } catch (\Throwable $e) {
            // fallback defaults
        }

        return view('admins.rack_part_stocks.index', compact('minPercent', 'activeAreas', 'thresholdRules'));
    }

    public function updateThreshold(Request $request)
    {
        $validated = $request->validate([
            'min_percent' => 'required|integer|min:1|max:100',
            'active_areas' => 'nullable|array',
            'active_areas.*' => 'string',
            'threshold_rules' => 'nullable|array',
            'threshold_rules.*.min_qty' => 'required|integer|min:0',
            'threshold_rules.*.max_qty' => 'nullable|integer|min:0',
            'threshold_rules.*.percent' => 'required|integer|min:1|max:100',
        ]);

        \Illuminate\Support\Facades\DB::table('app_settings')->updateOrInsert(
            ['key' => 'rack_stock_min_percent'],
            ['value' => (string) $validated['min_percent'], 'updated_at' => now()]
        );

        $activeAreas = array_values(array_map('strtoupper', $validated['active_areas'] ?? []));
        \Illuminate\Support\Facades\DB::table('app_settings')->updateOrInsert(
            ['key' => 'rack_stock_active_areas'],
            ['value' => json_encode($activeAreas), 'updated_at' => now()]
        );

        $rules = [];
        foreach ($validated['threshold_rules'] ?? [] as $r) {
            $rules[] = [
                'min_qty' => (int) $r['min_qty'],
                'max_qty' => (isset($r['max_qty']) && $r['max_qty'] !== '' && $r['max_qty'] !== null) ? (int) $r['max_qty'] : null,
                'percent' => (int) $r['percent'],
            ];
        }
        \Illuminate\Support\Facades\DB::table('app_settings')->updateOrInsert(
            ['key' => 'rack_stock_threshold_rules'],
            ['value' => json_encode($rules), 'updated_at' => now()]
        );

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan Auto Request berhasil disimpan (Default: ' . $validated['min_percent'] . '%, Rules: ' . count($rules) . ', Area: ' . (empty($activeAreas) ? 'Tidak ada' : implode(', ', $activeAreas)) . ').',
        ]);
    }

    public function data(Request $request)
    {
        $query = RackPartStock::query()->orderBy('rack_no')->orderBy('rack')->orderBy('cell');

        $areaPrefix = strtoupper(trim((string) $request->input('area_prefix', '')));
        if ($areaPrefix !== '' && $areaPrefix !== 'ALL') {
            $query->where('rack', 'like', $areaPrefix . '%');
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('lokasi', function ($row) {
                $r = trim((string) $row->rack);
                $c = trim((string) $row->cell);
                if ($r !== '' && $c !== '') {
                    return $r . ' ' . $c;
                }
                return $r !== '' ? $r : ($c !== '' ? $c : '-');
            })
            ->addColumn('action', function ($row) {
                return '<button type="button" class="btn btn-warning btn-sm" title="Edit" onclick="openEditStockModal('
                    . $row->id . ', \''
                    . e($row->rack_no) . '\', \''
                    . e($row->item_code ?? '') . '\', \''
                    . e($row->rack . ' ' . $row->cell) . '\', '
                    . (int) $row->qty_per_pack . ', '
                    . (int) $row->max_qty . ', '
                    . (int) $row->current_qty
                    . ')"><i class="fas fa-edit"></i></button>';
            })
            ->rawColumns(['action'])
            ->make(true);
    }

    public function syncFromLabel()
    {
        $labels = RackPartList::all(['rack_no', 'item_code', 'part_name', 'rack', 'cell']);
        $inserted = 0;
        $updated = 0;

        $toArray = function ($val): array {
            if (is_array($val)) {
                return array_values($val);
            }
            if ($val === null || $val === '') {
                return [];
            }
            if (is_string($val)) {
                $decoded = json_decode($val, true);
                if (is_array($decoded)) {
                    return array_values($decoded);
                }
                return array_map('trim', explode(',', trim($val, '[]"\' ')));
            }
            return [(string) $val];
        };

        $getAreaPrefix = function (string $rackStr): string {
            $upper = strtoupper(trim($rackStr));
            if ($upper === '') {
                return '';
            }
            if (str_starts_with($upper, 'GR')) {
                return 'GR';
            }
            return $upper[0];
        };

        foreach ($labels as $label) {
            $rackNo = trim((string) $label->rack_no);
            if ($rackNo === '') {
                continue;
            }

            $racks = $toArray($label->rack);
            $cells = $toArray($label->cell);
            $max = max(count($racks), count($cells));

            if ($max === 0) {
                $racks = [''];
                $cells = [''];
                $max = 1;
            }

            // Kelompokkan pasangan rack+cell per area prefix
            $groupedByArea = [];
            for ($i = 0; $i < $max; $i++) {
                $r = isset($racks[$i]) ? trim((string) $racks[$i]) : '';
                $c = isset($cells[$i]) ? trim((string) $cells[$i]) : '';

                if ($r === '' && $c === '' && $max > 1) {
                    continue;
                }

                $prefix = $getAreaPrefix($r);
                $loc = ($r !== '' && $c !== '') ? ($r . ' ' . $c) : ($r !== '' ? $r : $c);
                if (! isset($groupedByArea[$prefix])) {
                    $groupedByArea[$prefix] = [];
                }
                if ($loc !== '' && ! in_array($loc, $groupedByArea[$prefix], true)) {
                    $groupedByArea[$prefix][] = $loc;
                }
            }

            if (empty($groupedByArea)) {
                $groupedByArea[''] = [];
            }

            $validKeys = [];
            foreach ($groupedByArea as $prefix => $locations) {
                $combinedRack = implode(', ', $locations);
                $combinedCell = '';
                $validKeys[] = $combinedRack . '||' . $combinedCell;

                $existing = RackPartStock::where('rack_no', $rackNo)
                    ->where('rack', $combinedRack)
                    ->where('cell', $combinedCell)
                    ->first();

                if ($existing) {
                    if ($existing->item_code !== $label->item_code || $existing->part_name !== $label->part_name) {
                        $existing->update([
                            'item_code' => $label->item_code,
                            'part_name' => $label->part_name,
                        ]);
                        $updated++;
                    }
                } else {
                    RackPartStock::create([
                        'rack_no' => $rackNo,
                        'item_code' => $label->item_code,
                        'part_name' => $label->part_name,
                        'rack' => $combinedRack,
                        'cell' => $combinedCell,
                        'qty_per_pack' => 0,
                        'max_qty' => 0,
                        'current_qty' => 0,
                    ]);
                    $inserted++;
                }
            }

            // Hapus slot lama yang sudah tidak sesuai pengelompokan (jika qty masih 0 semua)
            RackPartStock::where('rack_no', $rackNo)
                ->where('qty_per_pack', 0)
                ->where('max_qty', 0)
                ->where('current_qty', 0)
                ->get()
                ->each(function ($row) use ($validKeys) {
                    $key = $row->rack . '||' . $row->cell;
                    if (! in_array($key, $validKeys, true)) {
                        $row->delete();
                    }
                });
        }

        return response()->json([
            'success' => true,
            'message' => "Sinkronisasi selesai: $inserted slot baru ditambahkan, $updated data part diperbarui.",
        ]);
    }

    public function update(Request $request, $id)
    {
        $validated = $request->validate([
            'qty_per_pack' => 'required|integer|min:0',
            'max_qty' => 'required|integer|min:0',
            'current_qty' => 'required|integer|min:0',
        ]);

        $stock = RackPartStock::findOrFail($id);
        $stock->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data stok rak berhasil diperbarui.',
        ]);
    }

    public function export(Request $request)
    {
        $query = RackPartStock::query()->orderBy('rack_no')->orderBy('rack')->orderBy('cell');

        $areaPrefix = strtoupper(trim((string) $request->input('area_prefix', '')));
        if ($areaPrefix !== '' && $areaPrefix !== 'ALL') {
            $query->where('rack', 'like', $areaPrefix . '%');
        }

        $rows = $query->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->fromArray([
            ['No', 'Rack No', 'Location', 'Qty Per Pack', 'Max Qty', 'Current Qty'],
        ], null, 'A1');

        $rowNum = 2;
        foreach ($rows as $index => $row) {
            $r = trim((string) $row->rack);
            $c = trim((string) $row->cell);
            $location = ($r !== '' && $c !== '') ? ($r . ' ' . $c) : ($r !== '' ? $r : $c);

            $sheet->setCellValue('A' . $rowNum, $index + 1);
            $sheet->setCellValue('B' . $rowNum, $row->rack_no);
            $sheet->setCellValue('C' . $rowNum, $location);
            $sheet->setCellValue('D' . $rowNum, (int) $row->qty_per_pack);
            $sheet->setCellValue('E' . $rowNum, (int) $row->max_qty);
            $sheet->setCellValue('F' . $rowNum, (int) $row->current_qty);
            $rowNum++;
        }

        $fileName = 'rack_stock_' . date('Ymd_His') . '.xlsx';
        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'excel' => 'required|file|mimes:xlsx,xls',
        ]);

        ini_set('max_execution_time', 0);
        set_time_limit(0);
        ini_set('memory_limit', '512M');

        $spreadsheet = IOFactory::load($request->file('excel')->getPathname());
        $rows = $spreadsheet->getActiveSheet()->toArray();

        $updated = 0;
        $inserted = 0;

        foreach (array_slice($rows, 1) as $row) {
            $rackNo = isset($row[1]) ? trim((string) $row[1]) : '';
            if ($rackNo === '') {
                continue;
            }

            $locationPrefix = isset($row[2]) ? strtoupper(trim((string) $row[2])) : '';

            $updateData = [];
            if (isset($row[3]) && trim((string) $row[3]) !== '') {
                $updateData['qty_per_pack'] = (int) $row[3];
            }
            if (isset($row[4]) && trim((string) $row[4]) !== '') {
                $updateData['max_qty'] = (int) $row[4];
            }
            if (isset($row[5]) && trim((string) $row[5]) !== '') {
                $updateData['current_qty'] = (int) $row[5];
            }

            $query = RackPartStock::where('rack_no', $rackNo);
            if ($locationPrefix !== '') {
                $query->where('rack', 'like', $locationPrefix . '%');
            }

            $targets = $query->get();

            if ($targets->isNotEmpty()) {
                if (! empty($updateData)) {
                    foreach ($targets as $target) {
                        $target->update($updateData);
                        $updated++;
                    }
                }
            } else {
                RackPartStock::create([
                    'rack_no' => $rackNo,
                    'rack' => $locationPrefix,
                    'cell' => '',
                    'qty_per_pack' => $updateData['qty_per_pack'] ?? 0,
                    'max_qty' => $updateData['max_qty'] ?? 0,
                    'current_qty' => $updateData['current_qty'] ?? 0,
                ]);
                $inserted++;
            }
        }

        return redirect()->back()->with('success', "Import selesai: $updated slot diperbarui, $inserted slot baru ditambahkan.");
    }
}
