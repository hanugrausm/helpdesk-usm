<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('audit_events',function(Blueprint $t){
            $t->id(); $t->string('actor',100); $t->string('actor_role',30);
            $t->string('action',80); $t->string('target',100)->nullable();
            $t->text('changes')->nullable(); $t->timestamp('created_at')->index();
        });
        // Deliberately separate from the backup payload; MFA keys use the installation APP_KEY.
        Schema::create('owner_mfa',function(Blueprint $t){
            $t->unsignedBigInteger('user_id')->primary();
            $t->text('secret'); $t->text('recovery_hashes'); $t->unsignedBigInteger('last_step')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('owner_mfa');
        Schema::dropIfExists('audit_events');
    }
};
