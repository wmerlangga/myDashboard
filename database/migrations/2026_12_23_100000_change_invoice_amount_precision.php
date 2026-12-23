<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

class ChangeInvoiceAmountPrecision extends Migration
{
    public function up()
    {
        DB::statement('ALTER TABLE invoice_exchanges MODIFY invoice_amount DECIMAL(17,6) NOT NULL, MODIFY total_amount DECIMAL(17,6) NULL');
    }

    public function down()
    {
        DB::statement('ALTER TABLE invoice_exchanges MODIFY invoice_amount DECIMAL(18,2) NOT NULL, MODIFY total_amount DECIMAL(18,2) NULL');
    }
}
