<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $primaryKey = 'transaction_id';

    protected $fillable = [
        'registration_id',
        'order_id',
        'presale_name',
        'amount',
        'payment_status',
        'payment_type',
        'snap_token',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'integer',
    ];

    public function registration()
    {
        return $this->belongsTo(Registration::class, 'registration_id', 'registration_id');
    }
}