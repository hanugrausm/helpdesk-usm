<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name', 70);
            $table->unsignedInteger('session_lifetime');
            $table->boolean('expire_on_close');
            $table->unsignedInteger('sla_high');
            $table->unsignedInteger('sla_medium');
            $table->unsignedInteger('sla_low');
            $table->string('announcement', 250)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('system_settings');
    }
};
