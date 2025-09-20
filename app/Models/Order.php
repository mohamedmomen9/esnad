<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $gaurded = ['id'];
    
    public function product() {
        return $this->belongsTo(Product::class);
    }
}
