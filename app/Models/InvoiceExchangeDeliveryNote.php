<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceExchangeDeliveryNote extends Model
{
    use SoftDeletes;

    protected $table = 'invoice_exchange_delivery_notes';

    protected $fillable = ['delivery_note_number'];
}
