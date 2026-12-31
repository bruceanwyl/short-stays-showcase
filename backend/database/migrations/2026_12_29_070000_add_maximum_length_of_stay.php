<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('room_types',fn(Blueprint $t)=>$t->unsignedSmallInteger('max_stay')->default(30));
        Schema::table('daily_rates',fn(Blueprint $t)=>$t->unsignedSmallInteger('max_stay')->default(30));
        // New, fictional weekend arrival constraints: deliberately visible in the calendar.
        // Existing booked contracts are not modified.
        DB::table('daily_rates')->whereRaw('DAYOFWEEK(night) IN (1, 7)')->where('min_stay',1)->update(['min_stay'=>2,'max_stay'=>7]);
    }
    public function down(): void {
        Schema::table('daily_rates',fn(Blueprint $t)=>$t->dropColumn('max_stay'));
        Schema::table('room_types',fn(Blueprint $t)=>$t->dropColumn('max_stay'));
    }
};
