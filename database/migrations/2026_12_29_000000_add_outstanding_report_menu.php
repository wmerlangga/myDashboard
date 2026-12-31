<?php

use Database\Seeders\ReportMenuSeeder;
use Illuminate\Database\Migrations\Migration;

class AddOutstandingReportMenu extends Migration
{
    public function up()
    {
        (new ReportMenuSeeder())->run();
    }

    public function down()
    {
        // The menu can be removed from Menu Management
    }
}
