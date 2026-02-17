<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'brand_id', 'salt_id', 'name', 'slug', 'sku',
        'description', 'form', 'pack_size', 'prescription_required', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'prescription_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class, 'brand_id');
    }

    public function salt(): BelongsTo
    {
        return $this->belongsTo(Salt::class, 'salt_id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')->orderBy('sort_order');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeInStock($query)
    {
        return $query->whereExists(function ($q) {
            $q->selectRaw(1)
                ->from('pharmacy_inventory_batches')
                ->whereColumn('pharmacy_inventory_batches.product_id', 'products.id')
                ->where('pharmacy_inventory_batches.qty', '>', 0)
                ->where('pharmacy_inventory_batches.expiry_date', '>', now())
                ->whereNull('pharmacy_inventory_batches.deleted_at');
        });
    }
}
