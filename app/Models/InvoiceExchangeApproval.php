<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InvoiceExchangeApproval extends Model
{
    public $timestamps = false;

    protected $fillable = ['step', 'user_id', 'approved_at'];

    protected $casts = ['approved_at' => 'datetime'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }
}
