<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campsites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->string('slug')->unique();
            $table->string('name_en');
            $table->string('name_ms')->nullable();
            $table->string('tagline_en')->nullable();
            $table->string('tagline_ms')->nullable();
            $table->text('description_en')->nullable();
            $table->text('description_ms')->nullable();
            $table->string('address')->nullable();
            $table->string('district')->nullable();
            $table->string('state')->nullable();
            $table->string('postcode', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->string('website')->nullable();
            $table->text('policies_en')->nullable();
            $table->text('policies_ms')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->string('plan_path')->nullable();
            $table->unsignedInteger('plan_width')->nullable();
            $table->unsignedInteger('plan_height')->nullable();
            $table->unsignedInteger('plan_version')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campsites');
    }
};
