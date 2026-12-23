<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PickingList extends Model
{
    protected $table = 'picking_lists';

    protected $fillable = [
        'code_rack',
        'item_code',
        'part_name',
        'area',
        'location',
        'type_tractor',
        'qty_pick',
    ];
}
