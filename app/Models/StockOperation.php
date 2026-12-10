<?php

namespace App\Models;

use App\Enums\StockOperationType;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockOperation extends Model
{
    use HasUuids;

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'type',
        'seller_id',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'type' => StockOperationType::class,
        ];
    }

    public function seller(): BelongsTo
    {
        return $this->belongsTo(Seller::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class, 'operation_id');
    }
}
