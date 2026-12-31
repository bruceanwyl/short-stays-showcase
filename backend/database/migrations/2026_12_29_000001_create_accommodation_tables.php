<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('resource_pools', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedSmallInteger('capacity'); $t->timestamps();
        });
        Schema::create('cancellation_policies', function (Blueprint $t) {
            $t->id(); $t->string('name'); $t->unsignedBigInteger('active_revision_id')->nullable(); $t->timestamps();
        });
        Schema::create('policy_revisions', function (Blueprint $t) {
            $t->id(); $t->foreignId('cancellation_policy_id')->constrained()->restrictOnDelete();
            $t->json('rules'); $t->timestamp('created_at');
        });
        Schema::table('cancellation_policies', function(Blueprint $t) {
            $t->foreign('active_revision_id')->references('id')->on('policy_revisions')->restrictOnDelete();
        });
        Schema::create('room_types', function(Blueprint $t) {
            $t->id(); $t->foreignId('resource_pool_id')->constrained()->restrictOnDelete();
            $t->foreignId('cancellation_policy_id')->constrained()->restrictOnDelete();
            $t->string('name'); $t->string('slug')->unique(); $t->text('description');
            $t->unsignedSmallInteger('tokens_required'); $t->unsignedInteger('base_nightly_cents');
            $t->unsignedSmallInteger('min_stay')->default(1); $t->timestamps();
        });
        Schema::create('daily_rates', function(Blueprint $t) {
            $t->id(); $t->foreignId('room_type_id')->constrained()->cascadeOnDelete();
            $t->date('night'); $t->unsignedInteger('nightly_cents');
            $t->foreignId('cancellation_policy_id')->constrained()->restrictOnDelete();
            $t->unsignedSmallInteger('min_stay')->default(1); $t->unique(['room_type_id','night']);
        });
        Schema::create('rate_plans', function(Blueprint $t) {
            $t->id(); $t->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $t->foreignId('cancellation_policy_id')->nullable()->constrained()->restrictOnDelete();
            $t->string('name'); $t->unsignedSmallInteger('discount_basis_points')->default(0);
            $t->unsignedSmallInteger('minimum_nights')->default(1); $t->timestamps();
        });
        Schema::create('maintenance_blocks', function(Blueprint $t) {
            $t->id(); $t->foreignId('resource_pool_id')->constrained()->restrictOnDelete();
            $t->date('start_date'); $t->date('end_date'); $t->unsignedSmallInteger('tokens'); $t->string('reason');
            $t->timestamps(); $t->index(['resource_pool_id','start_date','end_date']);
        });
        Schema::create('reservations', function(Blueprint $t) {
            $t->uuid('id')->primary(); $t->string('guest_token_hash',64)->unique(); $t->string('reference',20)->unique();
            $t->foreignId('resource_pool_id')->constrained()->restrictOnDelete();
            $t->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $t->foreignId('rate_plan_id')->constrained()->restrictOnDelete();
            $t->foreignId('cancellation_policy_id')->constrained()->restrictOnDelete();
            $t->foreignId('policy_revision_id')->constrained()->restrictOnDelete();
            $t->date('check_in'); $t->date('check_out'); $t->unsignedSmallInteger('tokens');
            $t->unsignedInteger('total_cents'); $t->json('policy_snapshot'); $t->json('quote_snapshot');
            $t->string('status',24); $t->timestamp('expires_at');
            $t->timestamp('confirmed_at')->nullable(); $t->timestamp('cancelled_at')->nullable();
            $t->unsignedInteger('refund_cents')->nullable(); $t->timestamps();
            $t->index(['resource_pool_id','status','check_in','check_out','expires_at'],'reservation_pool_window');
        });
    }
    public function down(): void {
        foreach (['reservations','maintenance_blocks','rate_plans','daily_rates','room_types'] as $table) Schema::dropIfExists($table);
        Schema::table('cancellation_policies',fn(Blueprint $t)=>$t->dropForeign(['active_revision_id']));
        Schema::dropIfExists('policy_revisions'); Schema::dropIfExists('cancellation_policies'); Schema::dropIfExists('resource_pools');
    }
};
