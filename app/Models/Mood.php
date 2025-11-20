<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Mood extends Model
{
    use HasFactory;
    
    // Relasi: Satu mood bisa dipakai di banyak jurnal
    public function journals()
    {
        return $this->hasMany(Journal::class);
    }
}