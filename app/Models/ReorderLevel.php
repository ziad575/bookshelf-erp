<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReorderLevel extends Model
{
    protected $fillable = [
        'branch_id',
        'book_id',
        'minimum_quantity',
    ];

    protected function casts(): array
    {
        return [
            'minimum_quantity' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}