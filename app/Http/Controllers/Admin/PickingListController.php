<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PickingList;
use App\Models\Rack;
use App\Models\RackPartStock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Yajra\DataTables\Facades\DataTables;

class PickingListController extends Controller
{
    public function index()
    {
        $areas = PickingList::select('area')->distinct()->orderBy('area')->pluck('area');
        $tractors = PickingList::select('type_tractor')->distinct()->orderBy('type_tractor')->pluck('type_tractor');

        return view('admins.picking_lists.index', compact('areas', 'tractors'));
    }

    public function data(Request $request)
    {
        $query = PickingList::query()->orderBy('location')->orderBy('area')->orderBy('type_tractor')->orderBy('code_rack');

        if ($request->filled('location') && $request->location !== 'ALL') {
            $query->where('location', $request->location);
        }
        if ($request->filled('area') && $request->area !== 'ALL') {
            $query->where('area', $request->area);
        }
        if ($request->filled('type_tractor') && $request->type_tractor !== 'ALL') {
            $query->where('type_tractor', $request->type_tractor);
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('part_info', function ($row) {
                $code = $row->item_code ?: '-';
                $name = $row->part_name ?: '-';
                return '<strong>' . e($code) . '</strong><br><small class="text-muted">' . e($name) . '</small>';
            })
            ->rawColumns(['part_info'])
            ->make(true);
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

        $sheetRules = [
            'sub_assy'   => 'M',
            'main_line'  => 'M',
            'inspeksi'   => 'I',
            'mowcol'     => 'E',
            'transmisi'  => 'W',
            'front_axle' => 'W',
            'sub_engine' => 'W',
        ];

        $accumulated = [];
        $areaLocations = [];
        $allCodeRacks = [];
        $validRacksCache = [];

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetTitleLower = strtolower(trim($sheet->getTitle()));
            $matchedArea = null;
            $matchedLocation = null;

            foreach ($sheetRules as $areaKey => $locCode) {
                if (str_contains($sheetTitleLower, $areaKey)) {
                    $matchedArea = $areaKey;
                    $matchedLocation = $locCode;
                    break;
                }
            }

            if ($matchedArea === null) {
                continue;
            }

            $areaLocations[$matchedArea] = $matchedLocation;

            if (! isset($validRacksCache[$matchedLocation])) {
                $validRacksCache[$matchedLocation] = RackPartStock::where('rack', 'like', $matchedLocation . '%')
                    ->pluck('rack_no')
                    ->map(fn ($r) => strtoupper(trim((string) $r)))
                    ->flip()
                    ->all();
            }
            $validRacksForLocation = $validRacksCache[$matchedLocation];

            $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestColumn());
            $highestRow = $sheet->getHighestRow();
            $startColIndex = Coordinate::columnIndexFromString('R'); // 18

            // Baca header tipe traktor di Row 8 mulai kolom R sampai sel kosong
            $tractorCols = [];
            for ($col = $startColIndex; $col <= $highestColumnIndex; $col++) {
                $colLetter = Coordinate::stringFromColumnIndex($col);
                $cell = $sheet->getCell($colLetter . '8');
                $val = trim((string) $cell->getCalculatedValue());

                if ($val === '') {
                    break;
                }

                if ($cell->getStyle()->getFont()->getStrikethrough()) {
                    continue;
                }

                $tractorCols[$col] = $val;
            }

            if (empty($tractorCols)) {
                continue;
            }

            // Baca data mulai Row 9
            for ($row = 9; $row <= $highestRow; $row++) {
                $rackCell = $sheet->getCell('K' . $row);
                $codeRack = trim((string) $rackCell->getCalculatedValue());

                if ($codeRack === '' || $rackCell->getStyle()->getFont()->getStrikethrough()) {
                    continue;
                }

                if (! isset($validRacksForLocation[strtoupper($codeRack)])) {
                    continue;
                }

                foreach ($tractorCols as $col => $typeTractor) {
                    $colLetter = Coordinate::stringFromColumnIndex($col);
                    $qtyCell = $sheet->getCell($colLetter . $row);

                    if ($qtyCell->getStyle()->getFont()->getStrikethrough()) {
                        continue;
                    }

                    $rawQty = $qtyCell->getCalculatedValue();
                    if ($rawQty === null || trim((string) $rawQty) === '') {
                        continue;
                    }

                    $qty = (int) $rawQty;
                    if ($qty <= 0) {
                        continue;
                    }

                    if (! isset($accumulated[$matchedArea][$typeTractor][$codeRack])) {
                        $accumulated[$matchedArea][$typeTractor][$codeRack] = 0;
                    }
                    $accumulated[$matchedArea][$typeTractor][$codeRack] += $qty;
                    $allCodeRacks[$codeRack] = true;
                }
            }
        }

        if (empty($accumulated)) {
            return redirect()->back()->with('error', 'Tidak ada data valid yang ditemukan di file Excel.');
        }

        $racksMap = Rack::whereIn('Code_Rack', array_keys($allCodeRacks))
            ->get(['Code_Rack', 'Code_Item_Rack', 'Name_Item_Rack'])
            ->keyBy('Code_Rack');

        $now = Carbon::now()->format('Y-m-d H:i:s');
        $totalInserted = 0;

        DB::transaction(function () use ($accumulated, $areaLocations, $racksMap, $now, &$totalInserted) {
            foreach ($accumulated as $area => $byTractor) {
                $location = $areaLocations[$area];
                foreach ($byTractor as $typeTractor => $byRack) {
                    // Hapus semua list lama untuk (area, type_tractor) ini
                    PickingList::where('area', $area)
                        ->where('type_tractor', $typeTractor)
                        ->delete();

                    $batch = [];
                    foreach ($byRack as $codeRack => $qtyPick) {
                        $rackInfo = $racksMap->get($codeRack);
                        $batch[] = [
                            'code_rack' => $codeRack,
                            'item_code' => $rackInfo ? $rackInfo->Code_Item_Rack : null,
                            'part_name' => $rackInfo ? $rackInfo->Name_Item_Rack : null,
                            'area' => $area,
                            'location' => $location,
                            'type_tractor' => $typeTractor,
                            'qty_pick' => $qtyPick,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    foreach (array_chunk($batch, 500) as $chunk) {
                        PickingList::insert($chunk);
                        $totalInserted += count($chunk);
                    }
                }
            }
        });

        return redirect()->back()->with('success', "Import List Picking selesai: $totalInserted data berhasil disimpan.");
    }
}
