<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->foreignId('campsite_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        // Migrate the old emoji icons to the picker's icon keys.
        $map = [
            '🚻' => 'toilet',
            '🚿' => 'shower',
            '🔥' => 'fire',
            '🪑' => 'picnic',
            '🔌' => 'power',
            '🌊' => 'lake',
            '🚗' => 'parking',
            '📶' => 'wifi',
        ];

        foreach ($map as $emoji => $key) {
            DB::table('facilities')->where('icon', $emoji)->update(['icon' => $key]);
        }
    }

    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->dropForeign(['campsite_id']);
            $table->dropColumn('campsite_id');
        });
    }
};
