<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Order extends Model
{
    use HasFactory;

    
    public const STATUSES = ['pendiente', 'confirmado', 'enviado', 'entregado', 'cancelado'];

    
    public const FINAL = ['entregado', 'cancelado'];

    protected $fillable = [
        'user_id', 'product_id', 'producer_id', 'product_name', 'unit',
        'unit_price', 'quantity', 'total', 'status', 'note',
        'delivery_method', 'delivery_address', 'delivery_date', 'payment_method',
    ];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'total' => 'decimal:2', 'quantity' => 'integer', 'delivery_date' => 'date:Y-m-d'];
    }

    /** Comprador. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Productor que recibe el pedido. */
    public function producer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'producer_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
