<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AddNewArrivalToProductsTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (!Schema::hasTable('products') || Schema::hasColumn('products', 'new_arrival')) {
            return;
        }

        Schema::table('products', function (Blueprint $table) {
            $table->boolean('new_arrival')->default(false)->after('featured');
        });

        // Existing featured=1 rows were toggled under the "New Arrival" label prior to splitting.
        DB::table('products')->where('featured', 1)->update([
            'new_arrival' => 1,
            'featured'    => 0,
        ]);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'new_arrival')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('new_arrival');
            });
        }
    }
}
