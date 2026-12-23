<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class InvoiceExchangePurchaseOrder extends Model
{
    use SoftDeletes;

    protected $table = 'invoice_exchange_purchase_orders';

    protected $fillable = ['po_number'];
}
