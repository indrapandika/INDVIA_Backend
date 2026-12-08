<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Registration extends Model
{
    protected $table = 'registrations';

    protected $primaryKey = 'registration_id';

    protected $fillable = [
        'event_id', 'user_id', 'quantity', 'status'
    ];
    protected $casts = [
        'quantity' => 'integer',
    ];

    public function event(){
        return $this->belongsTo(Event::class, 'event_id');
    }

    public function user(){
        return $this->belongsTo(User::class, 'user_id');
    }

    public function ticket()
    {
        return $this->hasOne(Ticket::class, 'registration_id', 'registration_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'registration_id', 'registration_id');
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class, 'registration_id', 'registration_id');
    }
}