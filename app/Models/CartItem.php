<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = [
        'customer_id', 'session_id', 'product_id', 'branch_id',
        'qty', 'unit_price', 'selected_size', 'selected_color',
    ];

    protected $casts = [
        'qty'        => 'decimal:2',
        'unit_price' => 'decimal:2',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /** The chosen variant row (colour/size…), if any. */
    public function chosenVariant(): ?ProductVariant
    {
        if (!$this->selected_color || !$this->product) return null;
        return $this->product->variants->first(
            fn ($v) => mb_strtolower($v->variant_value) === mb_strtolower($this->selected_color)
        );
    }

    /** "Color: Maroon" — or null when the line has no variant. */
    public function getVariantLabelAttribute(): ?string
    {
        if (!$this->selected_color) return null;
        return ($this->chosenVariant()?->variant_name ?: 'Color') . ': ' . $this->selected_color;
    }

    /** Variant photo when it has one, otherwise the product's main photo. */
    public function getDisplayImageAttribute(): ?string
    {
        return $this->chosenVariant()?->image ?: $this->product?->image;
    }

    public function getLineTotalAttribute(): float
    {
        return round((float) $this->qty * (float) $this->unit_price, 2);
    }
}
