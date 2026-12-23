<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddPphToInvoiceExchanges extends Migration
{
    public function up()
    {
        if (! Schema::hasColumn('invoice_exchanges', 'pph_type')) {
            Schema::table('invoice_exchanges', function (Blueprint $table) {
                $table->string('pph_type', 10)->nullable();
                $table->decimal('pph_amount', 17, 6)->nullable();
            });
        }
    }

    public function down()
    {
        Schema::table('invoice_exchanges', function (Blueprint $table) {
            $table->dropColumn(['pph_type', 'pph_amount']);
        });
    }
}
