<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Payment extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ["payment_date" => "date", "estimate_date" => "date"];

    public function items()
    {
        return $this->hasMany(PaymentItem::class)->orderBy("id");
    }

    public function realization()
    {
        return $this->hasOne(Realization::class);
    }

    public function approvals()
    {
        return $this->hasMany(PaymentApproval::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class)->withTrashed();
    }

    public function supplierRekening()
    {
        return $this->belongsTo(SupplierRekening::class)->withTrashed();
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class)->withTrashed();
    }

    public function getSteps(): array
    {
        return config("payment.tiers.{$this->tier}.steps");
    }

    public function getNextStep(): ?string
    {
        $steps = $this->getSteps();
        $next = $this->current_step === null ? 0 : array_search($this->current_step, $steps) + 1;

        return $steps[$next] ?? null;
    }

    public function canPost(User $user, ?string $step): bool
    {
        if ($step === null) {
            return false;
        }

        $position = optional($user->position)->permission_key ?: optional($user->position)->name;

        return $user->isAdministrator()
            || (optional($user->department)->name === config("payment.department") && $position === config("payment.positions.$step"));
    }
}
