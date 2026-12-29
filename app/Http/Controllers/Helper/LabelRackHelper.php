<?php

namespace App\Http\Controllers\Helper;

use App\Models\RackPartList;

class LabelRackHelper
{
    /**
     * Decode and format JSON / raw string value from rack_part_lists (rack or cell).
     */
    public static function formatField($val): string
    {
        if (!$val) {
            return '';
        }
        $decoded = json_decode($val, true);
        if (is_array($decoded)) {
            return implode(', ', array_filter(array_map('trim', $decoded)));
        }
        return trim($val, '[]"\' ');
    }

    /**
     * Build 'No Rack' string from raw rack & cell fields, paired by index.
     */
    public static function buildNoRack($rawRack, $rawCell): string
    {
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

        $racks = $toArray($rawRack);
        $cells = $toArray($rawCell);
        $max = max(count($racks), count($cells));

        if ($max === 0) {
            return '-';
        }

        $pairs = [];
        for ($i = 0; $i < $max; $i++) {
            $r = isset($racks[$i]) ? trim((string) $racks[$i]) : '';
            $c = isset($cells[$i]) ? trim((string) $cells[$i]) : '';

            if ($r !== '' && $c !== '') {
                $pairs[] = $r . ' ' . $c;
            } elseif ($r !== '') {
                $pairs[] = $r;
            } elseif ($c !== '') {
                $pairs[] = $c;
            }
        }

        return ! empty($pairs) ? implode(', ', $pairs) : '-';
    }

    /**
     * Build mapping [ 'Code_Rack##Code_Item_Rack' => 'No Rack', 'Code_Rack' => 'No Rack' ]
     * for a collection / array of requests or rack items to prevent N+1 queries.
     *
     * @param \Illuminate\Support\Collection|array $requests
     * @return array
     */
    public static function getNoRackMap($requests): array
    {
        if (empty($requests)) {
            return [];
        }

        $rackNos = [];
        foreach ($requests as $r) {
            $codeRack = is_array($r) ? ($r['Code_Rack'] ?? null) : ($r->Code_Rack ?? null);
            if ($codeRack) {
                $rackNos[] = $codeRack;
            }
        }

        $rackNos = array_values(array_unique(array_filter($rackNos)));
        if (empty($rackNos)) {
            return [];
        }

        $labelList = RackPartList::whereIn('rack_no', $rackNos)
            ->get(['rack_no', 'item_code', 'rack', 'cell']);

        $map = [];
        foreach ($labelList as $l) {
            $noRack = self::buildNoRack($l->rack, $l->cell);

            if ($l->item_code) {
                $map[$l->rack_no . '##' . $l->item_code] = $noRack;
            }
            if (!isset($map[$l->rack_no])) {
                $map[$l->rack_no] = $noRack;
            }
        }

        return $map;
    }

    /**
     * Resolve No Rack for a single item from preloaded map.
     */
    public static function resolveNoRack(?string $codeRack, ?string $codeItem, array $map): string
    {
        if (!$codeRack) {
            return '-';
        }
        if ($codeItem && isset($map[$codeRack . '##' . $codeItem])) {
            return $map[$codeRack . '##' . $codeItem];
        }
        if (isset($map[$codeRack])) {
            return $map[$codeRack];
        }
        return '-';
    }

    /**
     * Get paired Rack + Cell location for a single Code_Rack with in-request static cache.
     */
    public static function getLocationForCodeRack(?string $codeRack): string
    {
        static $cache = [];
        $key = trim((string) $codeRack);
        if ($key === '') {
            return '-';
        }
        if (! isset($cache[$key])) {
            $pl = RackPartList::where('rack_no', $key)->first(['rack', 'cell']);
            $cache[$key] = $pl ? self::buildNoRack($pl->rack, $pl->cell) : '-';
        }
        return $cache[$key];
    }
}
