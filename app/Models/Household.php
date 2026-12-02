<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Household extends Model
{
    protected $guarded = [];

    protected $casts = ['prefs' => 'array', 'onboarded' => 'boolean', 'weekly_budget' => 'float'];

    protected static function booted(): void
    {
        static::creating(function (Household $h) {
            $h->uuid ??= (string) Str::uuid();
            do {
                $code = strtoupper(Str::random(6));
            } while (static::where('code', $code)->exists());
            $h->code ??= $code;
        });
    }

    public function store() { return $this->belongsTo(Store::class); }

    public function plans() { return $this->hasMany(MealPlan::class)->latest('id'); }

    public function currentPlan(): ?MealPlan { return $this->plans()->first(); }

    public function favorites() { return $this->belongsToMany(Recipe::class, 'favorites')->withTimestamps(); }

    public function pref(string $key, $default = null) { return data_get($this->prefs, $key, $default); }

    /** حصص كل وجبة: البالغ حصة كاملة والطفل نصف حصة */
    public function portions(): int
    {
        return max(1, (int) ceil($this->pref('adults', 2) + $this->pref('kids', 0) * 0.5));
    }
}
