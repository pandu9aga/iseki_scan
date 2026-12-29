<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Urgent extends Model
{
    use HasFactory;

    /**
     * Switch ON/OFF untuk menutup fitur request part urgent.
     * Jika TRUE, maka semua request part urgent (dari menu iseki_scan maupun iseki_marshalling)
     * DITUTUP dan TIDAK AKAN di-insert ke database.
     */
    const IS_URGENT_CLOSED = false;

    /**
     * Helper check apakah request part urgent sedang ditutup.
     */
    public static function isUrgentClosed(): bool
    {
        return self::IS_URGENT_CLOSED === true;
    }

    protected $table = 'urgents'; // Nama tabel

    protected $primaryKey = 'Id_Urgent'; // Nama primary key

    public $timestamps = false; // Jika tabel tidak memiliki created_at dan updated_at

    protected $fillable = [
        'Id_Type_User',
        'Id_User',
        'Code_Rack',
        'Area_Urgent',
        'Id_Request',
        'Id_Member',
        'Time_Urgent',
        'Id_Mistake',
        'Is_Marshalling',
        'Sequence_No_Record',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class, 'Id_Member', 'Id_Member');
    }

    // Relationship for when the reporter is a Member (Id_Type_User is NULL)
    public function reporterMember()
    {
        return $this->belongsTo(Member::class, 'Id_User', 'Id_Member');
    }

    // This could belong to User or Member depending on Id_User origin
    public function user()
    {
        return $this->belongsTo(User::class, 'Id_User', 'Id_User');
    }

    public function requestModel()
    {
        return $this->belongsTo(Request::class, 'Id_Request', 'Id_Request');
    }

    public function withdrawal()
    {
        return $this->belongsTo(Withdrawal::class, 'Id_Request', 'Id_Withdrawal');
    }

    public function mistake()
    {
        return $this->belongsTo(Mistake::class, 'Id_Mistake', 'Id_Mistake');
    }

    public function record()
    {
        return $this->belongsTo(Record::class, 'Id_Request', 'Id_Request');
    }

    public function rack()
    {
        return $this->belongsTo(Rack::class, 'Code_Rack', 'Code_Rack');
    }
}
