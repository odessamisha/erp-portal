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
            $table->string('sku',50)->after('auto_name')->nullable();
            $table->string('bas_name')->after('sku')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operation_autos', function (Blueprint $table) {
            //
            $table->dropColumn('sku');
            $table->dropColumn('bas_name');
        });
    }
};
