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
        Schema::table('operations', function (Blueprint $table) {
            //
            $table->string('bas_invoice_number',50)->after('bas_status')->nullable();
            $table->date('synced_with_1c_at')->after('bas_invoice_number')->nullable();
            $table->date('bas_invoice_date')->after('bas_invoice_number')->nullable();
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('operations', function (Blueprint $table) {
            //
            $table->dropColumn('synced_with_1c_at');
            $table->dropColumn('bas_invoice_number');
            $table->dropColumn('bas_invoice_date');
        });
    }
};
