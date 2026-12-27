<?php

use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

class AddIsActiveSoundToBusinessTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasColumn('business', 'is_active_sound')) {
            Schema::table('business', function (Blueprint $table) {
                //Notification sounds were always on before this setting existed,
                //so keep them on for every business already in the system.
                $table->integer('is_active_sound')->default(1)->after('currency_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('business', 'is_active_sound')) {
            Schema::table('business', function (Blueprint $table) {
                $table->dropColumn('is_active_sound');
            });
        }
    }
}
