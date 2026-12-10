<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'ticket_type_id',
        'holder_name',
        'holder_email',
        'holder_cpf',
        'code',
        'used_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'used_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function ticketType()
    {
        return $this->belongsTo(TicketType::class);
    }

    public function event()
    {
        return $this->hasOneThrough(Event::class, TicketType::class, 'id', 'id', 'ticket_type_id', 'event_id');
    }
}
