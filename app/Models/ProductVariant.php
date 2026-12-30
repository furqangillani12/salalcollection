<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A product option. Currently used for colours (variant_name = 'Color'):
 * variant_value is the colour name, hex the swatch, image an optional photo.
 */
class ProductVariant extends Model
{
    public const COLOR = 'Color';

    protected $fillable = [
        'product_id', 'variant_name', 'variant_value', 'hex', 'image',
        'price_adjustment', 'stock', 'is_available', 'sort_order',
    ];

    protected $casts = [
        'is_available' => 'boolean',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getNameAttribute(): string
    {
        return (string) $this->variant_value;
    }

    public function getSwatchAttribute(): string
    {
        return $this->hex ?: '#d1d5db';
    }
}
