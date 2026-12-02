<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Store extends Model
{
    protected $guarded = [];

    protected $casts = ['cities' => 'array', 'is_active' => 'boolean', 'has_delivery' => 'boolean', 'price_factor' => 'float'];

    public const TYPES = ['hyper' => 'هايبر ماركت', 'super' => 'سوبر ماركت', 'baqala' => 'بقالة / تموينات'];

    public function prices() { return $this->hasMany(StorePrice::class); }

    public function typeLabel(): string { return self::TYPES[$this->type] ?? $this->type; }

    public function scopeActive($q) { return $q->where('is_active', true)->orderBy('sort'); }

    public function scopeInCity($q, ?string $city)
    {
        return $city ? $q->whereJsonContains('cities', $city) : $q;
    }
}
