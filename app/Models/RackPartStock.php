<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RackPartStock extends Model
{
    protected $table = 'rack_part_stocks';

    protected $fillable = [
        'rack_no',
        'item_code',
        'part_name',
        'rack',
        'cell',
        'qty_per_pack',
        'max_qty',
        'current_qty',
    ];
}
