<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id',
        'product_slug',
        'product_title',
        'category_label',
        'unit_price_bob',
        'quantity',
        'subtotal_bob',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_bob' => 'float',
            'quantity' => 'integer',
            'subtotal_bob' => 'float',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
