<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'name', 'description', 'price', 'type',
        'file_path', 'cover_image', 'is_active',
    ];

    protected $casts = [
        'price' => 'float',
        'is_active' => 'boolean',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function serialKeys(): HasMany
    {
        return $this->hasMany(ProductSerialKey::class);
    }

    public function availableSerialKeys(): HasMany
    {
        return $this->hasMany(ProductSerialKey::class)->where('is_sold', false);
    }
}
