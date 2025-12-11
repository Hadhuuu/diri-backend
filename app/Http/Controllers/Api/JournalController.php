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


    // --- READ (Baca & SEARCH & FILTER CANGGIH) ---
    public function index(Request $request)
    {
        $query = Journal::with('mood')->where('user_id', Auth::id());


        // 1. Filter Keyword
        if ($request->keyword) {
            $query->where('content', 'like', '%' . $request->keyword . '%');
        }


        // 2. Filter Mood (Bisa banyak, misal: 1,3,5)
        if ($request->mood_ids) {
            // Expecting string "1,2,3" -> convert to array
            $moodIds = explode(',', $request->mood_ids);
            $query->whereIn('mood_id', $moodIds);
        }


        // 3. Filter Media (Specific)
        if ($request->media_type) {
            if ($request->media_type == 'photo') $query->whereNotNull('image_path');
            if ($request->media_type == 'voice') $query->whereNotNull('voice_path');
            if ($request->media_type == 'music') $query->whereNotNull('music_link');
        }


        // 4. Filter Tanggal (Range)
        if ($request->start_date && $request->end_date) {
            $query->whereBetween('date', [$request->start_date, $request->end_date]);
        }


        // 5. Sorting
        $sort = $request->sort ?? 'newest';
       
        // Pinned selalu di atas, kecuali user minta sort 'oldest' secara eksplisit tanpa pin
        $query->orderBy('is_pinned', 'desc');
       
        if ($sort == 'oldest') {
            $query->orderBy('date', 'asc')->orderBy('created_at', 'asc');
        } else {
            $query->orderBy('date', 'desc')->orderBy('created_at', 'desc');
        }


        $journals = $query->get()->map(function ($journal) {
            if ($journal->image_path) $journal->image_url = url('storage/' . $journal->image_path);
            if ($journal->voice_path) $journal->voice_url = url('storage/' . $journal->voice_path);
            return $journal;
        });


        return response()->json(['data' => $journals]);
    }


    // --- TOGGLE PIN (DENGAN LIMIT) ---
    public function togglePin($id)
    {
        $user = Auth::user();
        $journal = Journal::where('user_id', $user->id)->findOrFail($id);


        if (!$journal->is_pinned) {
            // Mau nge-pin, cek dulu jumlah pin sekarang
            $pinnedCount = Journal::where('user_id', $user->id)->where('is_pinned', true)->count();
            if ($pinnedCount >= 3) {
                return response()->json(['message' => 'Maksimal 3 jurnal yang disematkan.'], 400); // Error 400
            }
        }


        $journal->is_pinned = !$journal->is_pinned;
        $journal->save();


        return response()->json([
            'message' => $journal->is_pinned ? 'Jurnal disematkan' : 'Pin dilepas',
            'data' => $journal
        ]);
    }


    // --- UPDATE (Edit Jurnal) ---
    public function update(Request $request, $id)
    {
        $journal = Journal::where('user_id', Auth::id())->findOrFail($id);

        $request->validate([
            'mood_id' => 'required|exists:moods,id',
            'content' => 'required|string',
            'date' => 'required|date',
            'image' => 'nullable|image|max:2048',
            'voice' => 'nullable|file|mimes:audio,mpeg,mpga,mp3,wav,aac|max:5120',
        ]);

        // 1. CEK PERMINTAAN HAPUS FOTO
        if ($request->delete_image == '1') {
            if ($journal->image_path && Storage::disk('public')->exists($journal->image_path)) {
                Storage::disk('public')->delete($journal->image_path);
            }
            $journal->image_path = null;
        }

        // 2. CEK PERMINTAAN HAPUS SUARA
        if ($request->delete_voice == '1') {
            if ($journal->voice_path && Storage::disk('public')->exists($journal->voice_path)) {
                Storage::disk('public')->delete($journal->voice_path);
            }
            $journal->voice_path = null;
        }

        // 3. UPDATE DATA STANDAR
        $journal->mood_id = $request->mood_id;
        $journal->content = $request->content;
        $journal->date = $request->date;
        $journal->music_link = $request->music_link; // Bisa null kalau dihapus di UI

        // 4. UPLOAD FOTO BARU (Jika Ada)
        if ($request->hasFile('image')) {
            // Hapus lama dulu kalau ada (biar ga numpuk)
            if ($journal->image_path && Storage::disk('public')->exists($journal->image_path)) {
                Storage::disk('public')->delete($journal->image_path);
            }
            $path = $request->file('image')->store('journal_images', 'public');
            $journal->image_path = $path;
        }

        // 5. UPLOAD SUARA BARU (Jika Ada)
        if ($request->hasFile('voice')) {
            if ($journal->voice_path && Storage::disk('public')->exists($journal->voice_path)) {
                Storage::disk('public')->delete($journal->voice_path);
            }
            $path = $request->file('voice')->store('journal_voices', 'public');
            $journal->voice_path = $path;
        }

        $journal->save();

        return response()->json([
            'message' => 'Jurnal berhasil diperbarui',
            'data' => $journal
        ]);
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