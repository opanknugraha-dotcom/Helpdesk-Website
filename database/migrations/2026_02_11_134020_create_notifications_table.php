<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();

            // PENERIMA NOTIFIKASI
            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();

            // PENGIRIM AKSI (user/admin yang memicu notif)
            $table->foreignId('sender_id')
                  ->nullable()
                  ->constrained('users')
                  ->nullOnDelete();

            $table->string('type'); // 'verification', 'ticket_reply', 'ticket_status'
            $table->string('title');
            $table->text('message');

            $table->json('attachments')->nullable();

            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();

            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // INDEX BIAR CEPAT
            $table->index(['user_id', 'created_at']);
            $table->index(['user_id', 'read_at']);
            $table->index(['sender_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
