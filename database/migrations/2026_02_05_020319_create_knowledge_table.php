<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('knowledge', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('attachment')->nullable();
            
            // Tambahkan kolom ini untuk fitur playlist
            // nullable() digunakan agar video bisa ada tanpa masuk playlist (kategori "Semua")
            // constrained('playlists') menghubungkannya ke tabel playlists
            // onDelete('set null') agar jika playlist dihapus, videonya TIDAK ikut terhapus
            $table->foreignId('playlist_id')
                  ->nullable()
                  ->constrained('playlists')
                  ->onDelete('set null');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('knowledge');
    }
};