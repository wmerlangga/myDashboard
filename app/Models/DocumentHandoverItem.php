<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DocumentHandoverItem extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['is_ok' => 'boolean'];

    public function invoiceExchange()
    {
        return $this->belongsTo(InvoiceExchange::class)->withTrashed();
    }
}
