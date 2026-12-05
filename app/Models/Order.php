<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'invoice_number',
        'authorization_code',
        'billing_name',
        'billing_email',
        'billing_nit',
        'billing_company',
        'payment_method',
        'status',
        'coupon_code',
        'discount_percent',
        'subtotal_bob',
        'discount_bob',
        'total_bob',
        'purchased_at',
        'libelula_identificador',
        'libelula_transaction_id',
        'libelula_codigo_recaudacion',
        'libelula_payment_url',
        'libelula_qr_url',
        'libelula_invoice_id',
        'libelula_invoice_url',
        'libelula_raw_response',
        'confirmation_email_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_bob' => 'float',
            'discount_bob' => 'float',
            'total_bob' => 'float',
            'discount_percent' => 'integer',
            'purchased_at' => 'datetime',
            'confirmation_email_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
