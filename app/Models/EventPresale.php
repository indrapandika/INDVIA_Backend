<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class EventPresale extends Model
{
    protected $table = 'event_presales';

    protected $primaryKey = 'presale_id';

    protected $fillable = [
        'event_id',
        'name',
        'price',
        'starts_at',
        'ends_at',
        'quota',
    ];

    protected $casts = [
        'price' => 'integer',
        'quota' => 'integer',
    ];

    protected $appends = ['status'];

    public function getStatusAttribute(): string
    {
        $now = now();
        $start = Carbon::parse($this->starts_at);
        $end = Carbon::parse($this->ends_at);

        if ($now->lt($start)) {
            return 'upcoming';
        }

        if ($now->gt($end)) {
            return 'ended';
        }

        return 'active';
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'event_id', 'event_id');
    }
}