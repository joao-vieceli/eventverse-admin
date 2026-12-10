<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'category',
        'starts_at',
        'ends_at',
        'capacity',
        'image_url',
        'matterport_url',
        'is_live',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_live' => 'boolean',
        ];
    }

    public function ticketTypes()
    {
        return $this->hasMany(TicketType::class);
    }

    public function purchases()
    {
        return $this->hasMany(Purchase::class);
    }

    /**
     * Todas as compras que envolvem este evento: legadas (event_id direto)
     * e multi-evento do carrinho (via ingressos deste evento).
     */
    public function allPurchases()
    {
        return Purchase::query()->where(function ($q) {
            $q->where('purchases.event_id', $this->id)
                ->orWhereHas('tickets.ticketType', fn ($t) => $t->where('event_id', $this->id));
        });
    }

    public function scopePublished($query)
    {
        return $query->whereIn('status', ['published', 'live']);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('starts_at', '>', now());
    }
}
