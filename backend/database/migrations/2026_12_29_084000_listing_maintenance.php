<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use App\Domain\Pricing;

return new class extends Migration {
 public function up():void {
  Schema::table('daily_rates',function(Blueprint $t){$t->unsignedSmallInteger('included_guests')->default(2);$t->boolean('closed_to_arrival')->default(false);$t->boolean('closed_to_departure')->default(false);});
  Schema::table('rate_plans',fn(Blueprint $t)=>$t->boolean('active')->default(true));
  foreach(DB::table('room_types')->get() as $room){
   $config=Pricing::config($room);
   if(in_array($room->slug,['garden-suite','garden-wing'],true)){
    $config['amenities']=['Wi-Fi','Air conditioning','Private terrace','Pool'];
    $config['sleeping_spaces']=array_map(fn($i)=>['name'=>'Bedroom '.$i,'beds'=>[['type'=>'king','quantity'=>1]]],range(1,$room->tokens_required));
    DB::table('room_types')->where('id',$room->id)->update(['pricing_config'=>json_encode($config)]);
   }
   Pricing::rebuild(DB::table('room_types')->find($room->id));
  }
 }
 public function down():void {
  Schema::table('rate_plans',fn(Blueprint $t)=>$t->dropColumn('active'));
  Schema::table('daily_rates',fn(Blueprint $t)=>$t->dropColumn(['included_guests','closed_to_arrival','closed_to_departure']));
 }
};
