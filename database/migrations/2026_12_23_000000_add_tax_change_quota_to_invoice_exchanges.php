<?php

use App\Models\Department;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddTaxChangeQuotaToInvoiceExchanges extends Migration
{
    public function up()
    {
        // Safe to run even if this was already applied by hand
        if (! Schema::hasColumn('invoice_exchanges', 'tax_change_quota')) {
            Schema::table('invoice_exchanges', function (Blueprint $table) {
                $table->unsignedTinyInteger('tax_change_quota')->default(0);
                $table->unsignedBigInteger('tax_changed_by')->nullable();
                $table->timestamp('tax_changed_at')->nullable();
                $table->string('previous_tax_invoice_number', 100)->nullable();
                $table->string('previous_tax_invoice_file')->nullable();
            });

            DB::table('invoice_exchanges')
                ->where('type', '!=', 'import')
                ->whereIn('supplier_id', DB::table('suppliers')->where('bisa_ubah_pajak', true)->pluck('id'))
                ->update(['tax_change_quota' => 1]);
        }

        // Departments used by the posting rules
        foreach (['Accounting', 'Purchasing'] as $name) {
            Department::withTrashed()->firstOrCreate(['name' => $name]);
        }
    }

    public function down()
    {
        Schema::table('invoice_exchanges', function (Blueprint $table) {
            $table->dropColumn(['tax_change_quota', 'tax_changed_by', 'tax_changed_at', 'previous_tax_invoice_number', 'previous_tax_invoice_file']);
        });
    }
}
