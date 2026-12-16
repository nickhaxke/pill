<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientBillItem extends Model
{
    protected $fillable = [
        'invoice_id',
        'client_id',
        'centre_id',
        'tariff_id',
        'source_type',
        'source_id',
        'description',
        'quantity',
        'unit_price',
        'line_total',
        'posted_by',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(ClientInvoice::class, 'invoice_id');
    }

    public function tariff(): BelongsTo
    {
        return $this->belongsTo(ServiceTariff::class, 'tariff_id');
    }
}
