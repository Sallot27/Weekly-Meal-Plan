<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorePrice extends Model
{
    protected $guarded = [];

    protected $casts = ['price' => 'float', 'offer_price' => 'float', 'offer_ends_at' => 'date', 'in_stock' => 'boolean'];

    public function store() { return $this->belongsTo(Store::class); }

    public function product() { return $this->belongsTo(Product::class); }

    public function effective(): float
    {
        return $this->hasOffer() ? $this->offer_price : $this->price;
    }

    public function hasOffer(): bool
    {
        return $this->offer_price !== null && $this->offer_price < $this->price
            && (! $this->offer_ends_at || $this->offer_ends_at->endOfDay()->isFuture());
    }
}
