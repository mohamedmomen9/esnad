<?php

namespace App\Models;

use App\Models\Ingredient;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $gaurded = ['id'];
    
    public function ingredients() {
        return $this->belongsToMany(Ingredient::class, 'product_ingredient')
            ->withPivot('grams_per_unit');
    }
}
