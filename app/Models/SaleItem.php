<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'book_id',
        'quantity',
        'unit_price_fils',
        'line_total_fils',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_fils' => 'integer',
            'line_total_fils' => 'integer',
        ];
    }

    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function returns(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class);
    }
}