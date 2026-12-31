<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
 public function up(): void {
  Schema::table('room_types',function(Blueprint $t){
   $t->json('pricing_config')->nullable();
  });
  Schema::table('daily_rates',function(Blueprint $t){
   $t->unsignedInteger('extra_guest_cents')->default(0);
   $t->boolean('manual_override')->default(false);
  });
  Schema::table('rate_plans',function(Blueprint $t){
   $t->unsignedSmallInteger('minimum_lead_days')->default(0);
   $t->string('adjustment_type')->default('percentage_down');
   $t->unsignedInteger('adjustment_value')->nullable();
  });
  foreach(DB::table('room_types')->get() as $r) { DB::table('room_types')->where('id',$r->id)->update(['pricing_config'=>json_encode(\App\Domain\Pricing::defaults($r))]); \App\Domain\Pricing::rebuild(DB::table('room_types')->find($r->id)); }
 }
 public function down(): void {
  Schema::table('rate_plans',fn(Blueprint $t)=>$t->dropColumn(['minimum_lead_days','adjustment_type','adjustment_value']));
  Schema::table('daily_rates',fn(Blueprint $t)=>$t->dropColumn(['extra_guest_cents','manual_override']));
  Schema::table('room_types',fn(Blueprint $t)=>$t->dropColumn('pricing_config'));
 }
};
