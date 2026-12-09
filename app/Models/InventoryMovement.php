<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InventoryMovement extends Model
{
    public const TYPE_OPENING = 'opening';

    public const TYPE_RECEIPT = 'purchase_receipt';

    public const TYPE_SALE = 'sale';

    public const TYPE_RETURN = 'return';

    public const TYPE_ADJUSTMENT = 'adjustment';

    public const TYPE_TRANSFER_OUT = 'transfer_out';

    public const TYPE_TRANSFER_IN = 'transfer_in';

    protected $fillable = [
        'branch_id',
        'book_id',
        'movement_type',
        'quantity_change',
        'reference_type',
        'reference_id',
        'created_by',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function transferDestination(): HasOne
    {
        return $this->hasOne(self::class, 'reference_id')
            ->where('movement_type', self::TYPE_TRANSFER_IN);
    }
}
