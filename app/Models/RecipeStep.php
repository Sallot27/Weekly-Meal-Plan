<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RecipeStep extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected $casts = ['product_keys' => 'array'];

    public const SECTIONS = ['prep' => 'التحضير', 'cook' => 'الطبخ', 'serve' => 'التقديم'];
}
