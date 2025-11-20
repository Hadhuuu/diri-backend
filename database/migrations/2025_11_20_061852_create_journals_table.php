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
        Schema::create('journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('mood_id')->constrained()->onDelete('cascade'); // Relasi ke tabel mood
            $table->text('content')->nullable(); // Isi tulisan
            $table->string('image_path')->nullable(); // Foto (opsional)
            $table->string('voice_path')->nullable(); // Voice note (opsional)
            $table->string('music_link')->nullable(); // Link Spotify (opsional)
            $table->date('date'); // Tanggal jurnal (untuk kalender)
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
