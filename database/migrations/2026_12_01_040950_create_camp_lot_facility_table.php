<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('camp_lot_facility', function (Blueprint $table) {
            $table->foreignId('camp_lot_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->cascadeOnDelete();

            $table->primary(['camp_lot_id', 'facility_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camp_lot_facility');
    }
};
