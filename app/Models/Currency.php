<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Currency extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    public function rates()
    {
        return $this->hasMany(CurrencyRate::class)->orderByDesc("rate_date");
    }

    public static function getCodes(): array
    {
        return static::orderBy("code")->pluck("code")->all();
    }

    // Latest selling rate up to the date, null when none is recorded
    public static function getSellRate(string $code, string $date): ?float
    {
        if ($code === "IDR") {
            return 1.0;
        }

        $currency = static::where("code", $code)->first();
        $rate = $currency ? $currency->rates()->whereDate("rate_date", "<=", $date)->first() : null;

        return $rate ? (float) $rate->sell_rate : null;
    }
}
