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
        Schema::create('pay_loads', function (Blueprint $table) {
            $table->id();
            $table->string('name')->default('none');
            $table->foreignId('provider_id')->constrained('providers')->cascadeOnDelete();
            $table->date('load_date')->isNotEmpty();
            $table->unsignedSmallInteger('qty')->default(0);
            $table->unsignedMediumInteger('suma')->default(0);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pay_loads');
    }
};
