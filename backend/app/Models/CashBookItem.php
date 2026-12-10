<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashBookItem extends Model
{
    protected $fillable = [
        'item_name',
        'quantity',
        'unit',
        'rate',
        'line_total',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'rate' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function entry(): BelongsTo
    {
        return $this->belongsTo(CashBookEntry::class, 'cash_book_entry_id');
    }
}
