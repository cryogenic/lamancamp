<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campsites', function (Blueprint $table) {
            $table->string('deposit_mode', 20)->default('fixed')->after('status');
            $table->boolean('allow_deposit_payment')->default(true)->after('deposit_mode');
        });

        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_option', 20)->default('full')->after('payment_status');
            $table->decimal('payable_amount', 10, 2)->nullable()->after('payment_option');
            $table->decimal('paid_amount', 10, 2)->default(0)->after('payable_amount');
        });

        DB::table('bookings')->update([
            'payable_amount' => DB::raw('total'),
        ]);

        DB::table('bookings')->where('payment_status', 'paid')->update([
            'paid_amount' => DB::raw('total'),
        ]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn(['payment_option', 'payable_amount', 'paid_amount']);
        });

        Schema::table('campsites', function (Blueprint $table) {
            $table->dropColumn(['deposit_mode', 'allow_deposit_payment']);
        });
    }
};
