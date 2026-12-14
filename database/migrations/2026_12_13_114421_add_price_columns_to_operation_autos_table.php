<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('operation_autos', function (Blueprint $table) {
            //
            $table->unsignedMediumInteger('price')->after('bas_name')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operation_autos', function (Blueprint $table) {
            //
            $table->dropColumn('price');
        });
    }
};
