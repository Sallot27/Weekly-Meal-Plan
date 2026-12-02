<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Recipe extends Model
{
    protected $guarded = [];

    protected $casts = [
        'meal_types' => 'array', 'vibes' => 'array', 'appliances' => 'array',
        'allergens' => 'array', 'diet_flags' => 'array', 'tags' => 'array',
    ];

    public const MEALS = ['breakfast' => 'الفطور', 'lunch' => 'الغداء', 'dinner' => 'العشاء', 'snack' => 'سناك'];

    public function ingredients() { return $this->hasMany(RecipeIngredient::class)->orderBy('position'); }

    public function steps() { return $this->hasMany(RecipeStep::class)->orderBy('position'); }

    public function getRouteKeyName(): string { return 'slug'; }

    public function totalMinutes(): int { return $this->prep_min + $this->cook_min; }
}
