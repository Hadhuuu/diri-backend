<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Journal;
use App\Models\Mood;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class JournalController extends Controller
{
    public function getMoods()
    {
        $moods = Mood::all();
        return response()->json(['data' => $moods]);
    }

    // --- CREATE (Simpan Baru) ---
    public function store(Request $request)
    {
        $request->validate([
            'mood_id' => 'required|exists:moods,id',
            'content' => 'nullable|string',
            'date' => 'required|date',
            'image' => 'nullable|image|max:5120', // Max 5MB
            'music_link' => 'nullable|string',
            // PERBAIKAN VALIDASI VOICE:
            // Kita pakai 'file' saja biar aman menerima format .aac/.m4a dari HP
            'voice' => 'nullable|file|max:10240', // Max 10MB
        ]);

        // 1. Handle Gambar
        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('journals', 'public');
        }

        // 2. Handle Voice (INI YANG KEMARIN HILANG)
        $voicePath = null;
        if ($request->hasFile('voice')) {
            $voicePath = $request->file('voice')->store('voices', 'public');
        }

        // 3. Simpan ke Database
        $journal = Journal::create([
            'user_id' => Auth::id(),
            'mood_id' => $request->mood_id,
            'content' => $request->content,
            'date' => $request->date,
            'image_path' => $imagePath,
            'voice_path' => $voicePath, // <--- Jangan lupa ini!
            'music_link' => $request->music_link,
        ]);

        return response()->json(['message' => 'Jurnal disimpan', 'data' => $journal], 201);
    }

    // --- READ (Baca & SEARCH) ---
    public function index(Request $request)
    {
        $keyword = $request->query('keyword');

        $query = Journal::with('mood')->where('user_id', Auth::id());

        if ($keyword) {
            $query->where('content', 'like', '%' . $keyword . '%');
        }

        $journals = $query->orderBy('date', 'desc')
                    ->orderBy('created_at', 'desc')
                    ->get()
                    ->map(function ($journal) {
                        if ($journal->image_path) {
                            $journal->image_url = url('storage/' . $journal->image_path);
                        }
                        // Pastikan URL Voice dikirim ke Flutter
                        if ($journal->voice_path) {
                            $journal->voice_url = url('storage/' . $journal->voice_path);
                        }
                        return $journal;
                    });

        return response()->json(['data' => $journals]);
    }

    // --- UPDATE (Edit Jurnal) ---
    public function update(Request $request, $id)
    {
        $journal = Journal::where('user_id', Auth::id())->findOrFail($id);

        $request->validate([
            'mood_id' => 'required|exists:moods,id',
            'content' => 'nullable|string',
            'date' => 'required|date',
            'image' => 'nullable|image|max:5120',
            'music_link' => 'nullable|string',
            'voice' => 'nullable|file|max:10240', // Validasi update voice
        ]);

        // Update data dasar
        $journal->mood_id = $request->mood_id;
        $journal->content = $request->content;
        $journal->date = $request->date;
        $journal->music_link = $request->music_link;

        // Cek Gambar Baru
        if ($request->hasFile('image')) {
            if ($journal->image_path) {
                Storage::disk('public')->delete($journal->image_path);
            }
            $journal->image_path = $request->file('image')->store('journals', 'public');
        }

        // Cek Voice Baru (INI JUGA DITAMBAHKAN)
        if ($request->hasFile('voice')) {
            if ($journal->voice_path) {
                Storage::disk('public')->delete($journal->voice_path);
            }
            $journal->voice_path = $request->file('voice')->store('voices', 'public');
        }

        $journal->save();

        return response()->json(['message' => 'Jurnal diperbarui']);
    }

    // --- DELETE (Hapus Jurnal) ---
    public function destroy($id)
    {
        $journal = Journal::where('user_id', Auth::id())->findOrFail($id);

        // Hapus file gambar
        if ($journal->image_path) {
            Storage::disk('public')->delete($journal->image_path);
        }
        
        // Hapus file suara
        if ($journal->voice_path) {
            Storage::disk('public')->delete($journal->voice_path);
        }

        $journal->delete();

        return response()->json(['message' => 'Jurnal dihapus']);
    }

    public function getCalendarData()
    {
        $journals = Journal::with('mood')
            ->where('user_id', Auth::id())
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($journal) {
                return [
                    'id' => $journal->id,
                    'date' => $journal->date,
                    'mood_color' => $journal->mood->color_code,
                    'mood_name' => $journal->mood->name,
                ];
            });

        return response()->json(['data' => $journals]);
    }
}