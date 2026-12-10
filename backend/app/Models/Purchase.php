<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'event_id',
        'total_amount',
        'payment_method',
        'status',
        'paid_at',
        'refunded_at',
        'refund_reason',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'paid_at' => 'datetime',
            'refunded_at' => 'datetime',
        ];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Eventos distintos do pedido. Pedidos do carrinho são multi-evento
     * (event_id null) — os eventos vêm dos tipos dos ingressos. Pedidos
     * legados de evento único retornam esse único evento.
     *
     * @return \Illuminate\Support\Collection<int, Event>
     */
    public function distinctEvents()
    {
        $fromTickets = $this->tickets
            ->map(fn (Ticket $t) => $t->ticketType?->event)
            ->filter()
            ->unique('id')
            ->values();

        if ($fromTickets->isNotEmpty()) {
            return $fromTickets;
        }

        return $this->event ? collect([$this->event]) : collect();
    }
}
