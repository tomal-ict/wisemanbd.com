<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddTemplateAndContentToLandingPagesTable extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            if (!Schema::hasColumn('landing_pages', 'template')) {
                $table->string('template', 40)->default('classic')->after('product_id');
            }
            if (!Schema::hasColumn('landing_pages', 'template_data')) {
                $table->longText('template_data')->nullable()->after('description');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('landing_pages', function (Blueprint $table) {
            if (Schema::hasColumn('landing_pages', 'template_data')) {
                $table->dropColumn('template_data');
            }
            if (Schema::hasColumn('landing_pages', 'template')) {
                $table->dropColumn('template');
            }
        });
    }
}
