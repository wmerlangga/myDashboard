<?php

use Database\Seeders\PaymentSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreatePaymentTables extends Migration
{
    public function up()
    {
        Schema::create('banks', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('name');
            $table->string('letter', 1);
            $table->string('account_number', 50);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('currencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 3)->unique();
            $table->string('name');
            $table->string('symbol', 10)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('currency_rates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('currency_id')->index();
            $table->date('rate_date');
            $table->decimal('sell_rate', 17, 6);
            $table->decimal('buy_rate', 17, 6);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->string('voucher_number', 30)->unique();
            $table->string('tier', 10)->index();
            $table->date('payment_date');
            $table->string('method', 10);
            $table->unsignedBigInteger('bank_id');
            $table->string('currency_code', 3);
            $table->unsignedBigInteger('supplier_id')->index();
            $table->unsignedBigInteger('supplier_rekening_id')->nullable();
            $table->string('payment_type', 10)->nullable();
            $table->date('estimate_date');
            $table->decimal('total_amount', 20, 6);
            $table->decimal('total_idr', 20, 2);
            $table->text('notes');
            $table->string('current_step', 20)->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id')->index();
            $table->unsignedBigInteger('invoice_exchange_id')->index();
            $table->decimal('invoice_amount', 17, 6);
            $table->decimal('pph_amount', 17, 6);
            $table->decimal('amount', 17, 6);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('payment_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id');
            $table->string('step', 20);
            $table->unsignedBigInteger('user_id');
            $table->timestamp('approved_at');
            $table->unique(['payment_id', 'step']);
        });

        (new PaymentSeeder())->run();
    }

    public function down()
    {
        foreach (['payment_approvals', 'payment_items', 'payments', 'currency_rates', 'currencies', 'banks'] as $table) {
            Schema::dropIfExists($table);
        }
    }
}
