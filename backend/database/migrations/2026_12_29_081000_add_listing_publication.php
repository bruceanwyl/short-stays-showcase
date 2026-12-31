<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {Schema::table('room_types',fn(Blueprint $t)=>$t->boolean('published')->default(true));}
 public function down():void {Schema::table('room_types',fn(Blueprint $t)=>$t->dropColumn('published'));}
};
