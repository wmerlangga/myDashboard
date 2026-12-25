<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddProfileFieldsToUsersTable extends Migration
{
    private const COLUMNS = [
        'gender' => 10, 'religion' => 20, 'marital_status' => 10, 'province_code' => 2,
        'regency_code' => 5, 'district_code' => 8, 'village_code' => 13, 'postal_code' => 10,
    ];

    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            foreach (self::COLUMNS as $name => $length) {
                $table->string($name, $length)->nullable();
            }
        });
    }

    public function down()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(array_keys(self::COLUMNS));
        });
    }
}
