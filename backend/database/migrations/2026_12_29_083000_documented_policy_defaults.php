<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
return new class extends Migration {
 public function up():void {
  DB::transaction(function(){
   DB::table('resource_pools')->orderBy('id')->lockForUpdate()->get();
   $defaults=[
    ['Coastal Flexible','Standard Flexible',['tiers'=>[['days'=>21,'refund_bps'=>10000],['days'=>7,'refund_bps'=>6500],['days'=>2,'refund_bps'=>2500],['days'=>0,'refund_bps'=>0]],'grace_hours'=>12,'grace_threshold_hours'=>48],['tiers'=>[['days'=>30,'refund_bps'=>10000],['days'=>14,'refund_bps'=>5000],['days'=>0,'refund_bps'=>0]],'grace_hours'=>24,'grace_threshold_hours'=>72]],
    ['Advance Saver','Strict Non-Refundable',['tiers'=>[['days'=>0,'refund_bps'=>0]],'grace_hours'=>4,'grace_threshold_hours'=>48],['tiers'=>[['days'=>0,'refund_bps'=>0]],'grace_hours'=>24,'grace_threshold_hours'=>72]]
   ];
   foreach($defaults as [$old,$new,$oldRules,$newRules]){
    $p=DB::table('cancellation_policies')->where('name',$old)->lockForUpdate()->first();
    if(!$p)continue;
    $r=DB::table('policy_revisions')->find($p->active_revision_id);
    if(json_decode($r->rules,true)!==$oldRules)continue; // preserve edits
    $rev=DB::table('policy_revisions')->insertGetId(['cancellation_policy_id'=>$p->id,'rules'=>json_encode($newRules),'created_at'=>now()]);
    DB::table('cancellation_policies')->where('id',$p->id)->update(['name'=>$new,'active_revision_id'=>$rev,'updated_at'=>now()]);
   }
  });
 }
 public function down():void {} // never rewrite booked snapshots or revision history.
};
