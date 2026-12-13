<?php

use Filament\Schemas\Components\Tabs\Tab;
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
        Schema::create('operation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('operation_id')->constrained('operations')->cascadeOnDelete();
            $table->string('sku')->isNotEmpty();
            $table->string('name')->isNotEmpty();
            $table->boolean('is_service')->default(true);
            $table->smallInteger('qty')->default(1);
            $table->unsignedMediumInteger('price')->isNotEmpty();
            $table->unsignedSmallInteger('vat_rate')->default(20);
            $table->unique(array('sku','operation_id'));
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('operation_items');
    }
};
