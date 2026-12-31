<?php

use Database\Seeders\DocumentHandoverSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateDocumentHandoverTables extends Migration
{
    public function up()
    {
        Schema::create('document_handovers', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 30)->index();
            $table->string('handover_number', 50)->unique();
            $table->date('handover_date');
            $table->text('notes');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('handed_over_by')->nullable();
            $table->timestamp('handed_over_at')->nullable();
            $table->unsignedBigInteger('received_by')->nullable();
            $table->timestamp('received_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('document_handover_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_handover_id')->index();
            $table->unsignedBigInteger('invoice_exchange_id')->index();
            $table->boolean('is_ok')->nullable(); // null = not received yet
            $table->timestamps();
            $table->softDeletes();
        });

        (new DocumentHandoverSeeder())->run();
    }

    public function down()
    {
        Schema::dropIfExists('document_handover_items');
        Schema::dropIfExists('document_handovers');
    }
}
