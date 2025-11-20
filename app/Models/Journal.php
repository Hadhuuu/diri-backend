<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Journal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 'mood_id', 'content', 'image_path', 'voice_path', 'music_link', 'date'
    ];
    // Jurnal dimiliki oleh User
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Jurnal punya satu Mood utama
    public function mood()
    {
        return $this->belongsTo(Mood::class);
    }
}