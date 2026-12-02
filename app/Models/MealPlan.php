<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MealPlan extends Model
{
    protected $guarded = [];

    protected $casts = ['week_start' => 'date', 'checked_items' => 'array', 'budget' => 'float', 'total_cost' => 'float', 'offer_savings' => 'float'];

    public function household() { return $this->belongsTo(Household::class); }

    public function store() { return $this->belongsTo(Store::class); }

    public function items() { return $this->hasMany(MealPlanItem::class)->orderBy('day')->orderByRaw("case meal_type when 'breakfast' then 1 when 'lunch' then 2 when 'dinner' then 3 else 4 end"); }
}
