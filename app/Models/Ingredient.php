<?php

namespace App\Models;

use App\Models\Product;
use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $gaurded = ['id'];

    public function products() {
        return $this->belongsToMany(Product::class, 'product_ingredient')
            ->withPivot('grams_per_unit');
    }

    public function belowThreshold(): bool
    {
        return $this->stock_grams < $this->low_limit;
    }
}
