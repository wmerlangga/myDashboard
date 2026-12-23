<?php

use Database\Seeders\InvoiceExchangeSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateInvoiceExchangeTables extends Migration
{
    public function up()
    {
        Schema::create('invoice_exchanges', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index();
            $table->string('queue_number', 50)->nullable()->unique();
            $table->string('transaction_number', 100)->unique();
            $table->string('office', 10)->nullable();
            $table->date('transaction_date');
            $table->date('invoice_print_date');
            $table->date('payment_estimate_date')->nullable();
            $table->unsignedBigInteger('supplier_id')->index();
            $table->unsignedBigInteger('supplier_rekening_id')->nullable();
            $table->string('tax_type', 10)->nullable();
            $table->string('tax_invoice_number', 100)->nullable();
            $table->string('tax_invoice_file')->nullable();
            $table->string('receipt_number', 100)->nullable();
            $table->string('invoice_number', 100);
            $table->string('invoice_file');
            $table->string('currency', 3)->nullable();
            $table->decimal('invoice_amount', 18, 2);
            $table->decimal('total_amount', 18, 2)->nullable();
            $table->text('notes');
            $table->string('current_step', 40)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->softDeletes();
        });

        $lines = ['invoice_exchange_purchase_orders' => 'po_number', 'invoice_exchange_delivery_notes' => 'delivery_note_number'];

        foreach ($lines as $name => $column) {
            Schema::create($name, function (Blueprint $table) use ($column) {
                $table->id();
                $table->unsignedBigInteger('invoice_exchange_id')->index();
                $table->string($column, 50);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        Schema::create('invoice_exchange_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('invoice_exchange_id');
            $table->string('step', 40);
            $table->unsignedBigInteger('user_id');
            $table->timestamp('approved_at');
            $table->unique(['invoice_exchange_id', 'step'], 'invoice_exchange_step_unique');
        });

        // Number formats and menus
        (new InvoiceExchangeSeeder())->run();
    }

    public function down()
    {
        foreach (['approvals', 'delivery_notes', 'purchase_orders'] as $suffix) {
            Schema::dropIfExists('invoice_exchange_'.$suffix);
        }
        Schema::dropIfExists('invoice_exchanges');
    }
}
