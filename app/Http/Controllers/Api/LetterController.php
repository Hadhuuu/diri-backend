<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FutureLetter; // Pastikan model ini ada (kita cek nanti)
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon; // Untuk urus tanggal

class LetterController extends Controller
{
    // 1. Lihat Daftar Surat
    public function index()
    {
        $letters = FutureLetter::where('user_id', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($letter) {
                // Tambahkan status apakah sudah boleh dibuka atau belum
                $openDate = Carbon::parse($letter->open_date);
                $isLocked = Carbon::now()->lt($openDate); // True jika Sekarang < Tanggal Buka

                return [
                    'id' => $letter->id,
                    'message' => $isLocked ? 'Pesan ini terkunci oleh waktu.' : $letter->message, // Sembunyikan isi jika terkunci
                    'open_date' => $letter->open_date,
                    'is_locked' => $isLocked,
                    'snippet' => $isLocked ? '???' : substr($letter->message, 0, 50) . '...', // Cuplikan
                    'created_at' => $letter->created_at->format('Y-m-d'),
                ];
            });

        return response()->json(['data' => $letters]);
    }

    // 2. Buat Surat Baru
    public function store(Request $request)
    {
        $request->validate([
            'message' => 'required|string',
            'open_date' => 'required|date|after:today', // Harus tanggal masa depan
        ]);

        $letter = FutureLetter::create([
            'user_id' => Auth::id(),
            'message' => $request->message,
            'open_date' => $request->open_date,
            'is_opened' => false,
        ]);

        return response()->json([
            'message' => 'Surat berhasil dikirim ke masa depan.',
            'data' => $letter
        ], 201);
    }
}