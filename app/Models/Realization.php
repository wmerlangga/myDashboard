<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Realization extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['realization_date' => 'date', 'posted_at' => 'datetime'];

    public static function createFromPayment(Payment $payment): self
    {
        return static::create([
            'payment_id' => $payment->id,
            'tier' => $payment->tier,
            'grand_total' => $payment->total_amount,
            'notes' => $payment->notes,
        ]);
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class)->withTrashed();
    }

    public function postedBy()
    {
        return $this->belongsTo(User::class, 'posted_by')->withTrashed();
    }

    public function canBePostedBy(User $user): bool
    {
        return $this->payment->canPost($user, config('payment.realization_step'));
    }
}
