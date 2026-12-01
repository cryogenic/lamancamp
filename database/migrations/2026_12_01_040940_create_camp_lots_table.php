<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('camp_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campsite_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('camp_lot_categories')->nullOnDelete();
            $table->string('code');
            $table->string('name_en');
            $table->string('name_ms')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ms')->nullable();
            $table->unsignedInteger('capacity')->default(2);
            $table->decimal('price_per_night', 10, 2)->default(0);
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->string('size_sqm', 30)->nullable();
            $table->string('shape', 20)->default('rect');
            $table->json('coordinates')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['campsite_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('camp_lots');
    }
};
