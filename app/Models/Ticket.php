<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    protected $table = 'tickets';

    protected $primaryKey = 'ticket_id';

    public $timestamps = false;

    protected $fillable = [
        'registration_id', 'ticket_code', 'qr_code'
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'registration_id');
    }

    public function attendance()
    {
        return $this->hasOne(Attendance::class, 'ticket_id', 'ticket_id');
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class, 'registration_id', 'registration_id');
    }
}