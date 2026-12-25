<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AutoRequestLog extends Model
{
    protected $table = 'auto_request_logs';

    protected $fillable = [
        'log_date',
        'log_time',
        'code_rack',
        'item_code',
        'part_name',
        'area',
        'location',
        'type_tractor',
        'current_qty',
        'max_qty',
        'qty_per_pack',
        'suggested_sum_request',
        'status',
        'reason',
        'id_request',
    ];

    public function request()
    {
        return $this->belongsTo(Request::class, 'id_request', 'Id_Request');
    }
}
