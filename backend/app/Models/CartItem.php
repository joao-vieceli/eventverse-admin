<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'cart_id',
        'ticket_type_id',
        'quantity',
        'holder_name',
        'holder_email',
        'holder_cpf',
    ];

    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }

    public function ticketType()
    {
        return $this->belongsTo(TicketType::class);
    }
}
