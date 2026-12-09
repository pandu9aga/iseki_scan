<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecordPhoto extends Model
{
    protected $table = 'record_photos';

    protected $primaryKey = 'Id_Record_Photo';

    public $timestamps = false;

    protected $fillable = [
        'Id_Record',
        'Photo_Path',
        'Created_At',
    ];

    public function record()
    {
        return $this->belongsTo(Record::class, 'Id_Record', 'Id_Record');
    }
}
