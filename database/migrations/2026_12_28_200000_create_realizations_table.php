<?php

use App\Models\Payment;
use App\Models\Realization;
use Database\Seeders\RealizationSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateRealizationsTable extends Migration
{
    public function up()
    {
        Schema::create('realizations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('payment_id')->index();
            $table->string('tier', 10)->index();
            $table->date('realization_date')->nullable();
            $table->decimal('admin_fee', 17, 6)->default(0);
            $table->decimal('grand_total', 20, 6);
            $table->text('notes');
            $table->unsignedBigInteger('posted_by')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Vouchers that were already fully approved
        Payment::all()->filter(function ($payment) {
            return $payment->current_step !== null && $payment->getNextStep() === null;
        })->each(function ($payment) {
            Realization::createFromPayment($payment);
        });

        (new RealizationSeeder())->run();
    }

    public function down()
    {
        Schema::dropIfExists('realizations');
    }
}
