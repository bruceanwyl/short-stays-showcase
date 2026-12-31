<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use App\Domain\Pricing;
return new class extends Migration {
 public function up():void {
  foreach(DB::table('room_types')->whereIn('slug',['garden-suite','garden-wing'])->get() as $room) {
   $c=Pricing::config($room);
   // Only enrich the originally seeded hotel when its configuration is still untouched.
   if($c!==Pricing::defaults($room))continue;
   DB::table('room_types')->where('id',$room->id)->update(['pricing_config'=>json_encode(Pricing::demoExamples($room,$c))]);
  }
 }
 public function down():void {} // Do not remove potentially edited merchant fees.
};
