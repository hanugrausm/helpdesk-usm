<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role')->default('mahasiswa')->index();
            $table->boolean('active')->default(true);
            $table->string('program_studi')->nullable();
        });
        Schema::table('tickets', function (Blueprint $table) {
            $table->foreignId('assignee_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('location')->nullable();
            $table->string('attachment')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->softDeletes();
            $table->index(['assignee_id', 'status']);
        });
        Schema::create('ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('label');
            $table->text('message')->nullable();
            $table->timestamps();
        });
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'read_at']);
        });
        Schema::create('access_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('role')->nullable();
            $table->string('method', 8);
            $table->string('route');
            $table->string('target')->nullable();
            $table->unsignedSmallInteger('status');
            $table->timestamp('created_at');
        });
        // Tiket lama tetap milik pelapor semula. Riwayat yang tidak tersedia tidak direka.
        DB::table('tickets')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $ticket) {
                $hours = ['high' => 8, 'medium' => 24, 'low' => 72][$ticket->priority] ?? 24;
                DB::table('tickets')->where('id', $ticket->id)->update([
                    'due_at' => Carbon::parse($ticket->created_at)->addHours($hours),
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_logs');
        Schema::dropIfExists('alerts');
        Schema::dropIfExists('ticket_events');
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropIndex(['assignee_id', 'status']);
            $table->dropForeign(['assignee_id']);
        });
        Schema::table('tickets', function (Blueprint $table) {
            $table->dropColumn(['assignee_id', 'location', 'attachment', 'due_at', 'resolved_at', 'rating', 'deleted_at']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropColumn(['role', 'active', 'program_studi']);
        });
    }
};
