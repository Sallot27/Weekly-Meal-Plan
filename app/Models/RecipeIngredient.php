<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecipeIngredient extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['quantity' => 'float'];

    public function product() { return $this->belongsTo(Product::class); }

    public function recipe() { return $this->belongsTo(Recipe::class); }
}
