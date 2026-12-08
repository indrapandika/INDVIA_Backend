<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Event extends Model
{
    protected $table = 'events';

    protected $primaryKey = 'event_id';

    protected $fillable = [
        'organizer_id',
        'category_id',
        'title',
        'slug',
        'description',
        'price',
        'images',
        'event_datetime',
        'quota',
        'status',
    ];

    protected $casts = [
        'images' => 'array',
        'price' => 'integer',
        'quota' => 'integer',
    ];

    protected $appends = [
        'poster_url',
        'images_url',
        'active_presale',
        'effective_price',
        'sale_status',
        'can_purchase',
        'sale_message',
        'next_sale_at',
        'tickets_sold',
    ];

    protected ?array $cachedSaleState = null;

    public function getTicketsSoldAttribute(): int
    {
        if (array_key_exists('registrations_sum_quantity', $this->attributes)) {
            return (int) ($this->attributes['registrations_sum_quantity'] ?? 0);
        }

        if (array_key_exists('registrations_count', $this->attributes)) {
            return (int) ($this->attributes['registrations_count'] ?? 0);
        }

        return (int) $this->registrations()
            ->whereIn('status', ['pending', 'pending_payment', 'approved', 'paid'])
            ->sum('quantity');
    }

    private function resolveSaleState(): array
    {
        if ($this->cachedSaleState !== null) {
            return $this->cachedSaleState;
        }

        $status = strtolower((string) $this->status);

        if ($status !== 'published') {
            $msg = match ($status) {
                'draft' => 'Acara belum dipublikasikan.',
                'cancelled' => 'Acara telah dibatalkan.',
                'completed' => 'Acara sudah selesai dilaksanakan.',
                'ongoing' => 'Acara sedang berlangsung dan pendaftaran telah ditutup.',
                default => 'Pendaftaran tidak tersedia saat ini.',
            };

            return $this->cachedSaleState = [
                'status' => 'closed',
                'can_purchase' => false,
                'message' => $msg,
                'next_sale_at' => null,
            ];
        }

        if ($this->event_datetime && now()->gte(Carbon::parse($this->event_datetime))) {
            return $this->cachedSaleState = [
                'status' => 'closed',
                'can_purchase' => false,
                'message' => 'Waktu pelaksanaan acara sudah dimulai atau berakhir.',
                'next_sale_at' => null,
            ];
        }

        if ((int) $this->quota > 0 && $this->tickets_sold >= (int) $this->quota) {
            return $this->cachedSaleState = [
                'status' => 'closed',
                'can_purchase' => false,
                'message' => 'Kuota peserta untuk acara ini sudah penuh.',
                'next_sale_at' => null,
            ];
        }

        $presales = $this->relationLoaded('presales')
            ? $this->presales
            : $this->presales()->get();

        if ($presales->isEmpty()) {
            return $this->cachedSaleState = [
                'status' => 'regular',
                'can_purchase' => true,
                'message' => 'Penjualan tiket reguler sedang dibuka.',
                'next_sale_at' => null,
            ];
        }

        $active = $this->active_presale;
        if ($active) {
            if (!empty($active->quota)) {
                $presaleSold = (int) $this->registrations()
                    ->whereIn('status', ['pending', 'pending_payment', 'approved', 'paid'])
                    ->whereHas('transaction', fn ($q) => $q->where('presale_name', $active->name))
                    ->sum('quantity');

                if ($presaleSold >= (int) $active->quota) {
                    return $this->cachedSaleState = [
                        'status' => 'closed',
                        'can_purchase' => false,
                        'message' => "Kuota {$active->name} sudah habis terjual.",
                        'next_sale_at' => null,
                    ];
                }
            }

            return $this->cachedSaleState = [
                'status' => 'presale',
                'can_purchase' => true,
                'message' => "Sesi {$active->name} sedang berlangsung.",
                'next_sale_at' => null,
            ];
        }

        $now = now();
        $nextUpcoming = $presales
            ->filter(fn ($tier) => $now->lt(Carbon::parse($tier->starts_at)))
            ->sortBy('starts_at')
            ->first();

        if ($nextUpcoming) {
            return $this->cachedSaleState = [
                'status' => 'upcoming',
                'can_purchase' => false,
                'message' => "Penjualan tiket belum dibuka. {$nextUpcoming->name} dimulai pada {$nextUpcoming->starts_at}.",
                'next_sale_at' => $nextUpcoming->starts_at,
            ];
        }

        return $this->cachedSaleState = [
            'status' => 'regular',
            'can_purchase' => true,
            'message' => 'Sesi presale berakhir. Tiket Reguler / OTS sedang dibuka.',
            'next_sale_at' => null,
        ];
    }

    public function getSaleStatusAttribute(): string
    {
        return $this->resolveSaleState()['status'];
    }

    public function getCanPurchaseAttribute(): bool
    {
        return $this->resolveSaleState()['can_purchase'];
    }

    public function getSaleMessageAttribute(): string
    {
        return $this->resolveSaleState()['message'];
    }

    public function getNextSaleAtAttribute(): ?string
    {
        return $this->resolveSaleState()['next_sale_at'];
    }

    public function getImagesUrlAttribute(): array
    {
        if (!is_array($this->images) || empty($this->images)) {
            return [];
        }

        return array_values(array_map(
            fn ($path) => url('storage/' . $path),
            $this->images
        ));
    }

    public function getPosterUrlAttribute(): ?string
    {
        return $this->images_url[0] ?? null;
    }

    public function getActivePresaleAttribute()
    {
        $presales = $this->relationLoaded('presales')
            ? $this->presales
            : $this->presales()->get();

        if ($presales->isEmpty()) {
            return null;
        }

        $now = now();

        return $presales->first(function ($tier) use ($now) {
            return $now->between(
                Carbon::parse($tier->starts_at),
                Carbon::parse($tier->ends_at)
            );
        });
    }

    public function getEffectivePriceAttribute(): int
    {
        $active = $this->active_presale;

        return $active ? (int) $active->price : (int) $this->price;
    }

    public function organizer()
    {
        return $this->belongsTo(User::class, 'organizer_id', 'user_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'category_id');
    }

    public function registrations()
    {
        return $this->hasMany(Registration::class, 'event_id', 'event_id');
    }

    public function presales()
    {
        return $this->hasMany(EventPresale::class, 'event_id', 'event_id')
            ->orderBy('starts_at');
    }

    public function checkers()
    {
        return $this->belongsToMany(User::class, 'event_checkers', 'event_id', 'user_id')
            ->withTimestamps();
    }
}