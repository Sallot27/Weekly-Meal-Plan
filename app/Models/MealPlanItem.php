<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MealPlanItem extends Model
{
    protected $guarded = [];

    protected $casts = ['is_leftover' => 'boolean', 'cooked_at' => 'datetime', 'servings' => 'float'];

    public const DAYS = ['الأحد', 'الاثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];

    public function recipe() { return $this->belongsTo(Recipe::class); }

    public function plan() { return $this->belongsTo(MealPlan::class, 'meal_plan_id'); }
}
