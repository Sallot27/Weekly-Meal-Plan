<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $guarded = [];

    protected $casts = ['tags' => 'array', 'allergens' => 'array', 'is_staple' => 'boolean', 'pack_size' => 'float', 'base_price' => 'float'];

    public function category() { return $this->belongsTo(Category::class); }

    public function prices() { return $this->hasMany(StorePrice::class); }
}
