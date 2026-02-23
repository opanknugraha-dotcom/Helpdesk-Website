<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Knowledge;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

class KnowledgeController extends Controller
{
    /**
     * Menampilkan daftar knowledge dengan fitur pencarian dan filter playlist.
     */
    public function index(Request $request)
    {
        $query = Knowledge::query();

        // Fitur Pencarian Judul/Deskripsi
        if ($request->has('search') && $request->search != '') {
            $searchTerm = '%' . $request->search . '%';
            $query->where(function($q) use ($searchTerm) {
                $q->where('title', 'like', $searchTerm)
                  ->orWhere('description', 'like', $searchTerm);
            });
        }

        // Fitur Filter berdasarkan Playlist ID
        if ($request->has('playlist_id') && $request->playlist_id != 'all') {
            $query->where('playlist_id', $request->playlist_id);
        }

        $data = $query->with('playlist')->latest()->get();
        return response()->json($data);
    }

    /**
     * Menyimpan data baru (Upload File atau Link YouTube).
     */
    public function store(Request $request)
{
    // Gunakan 0 untuk unlimited time jika file sangat besar (1GB)
    set_time_limit(0); 
    ini_set('memory_limit', '1200M'); 

    $request->validate([
        'title' => 'required|string|max:255',
        'description' => 'required',
        'playlist_id' => 'nullable|exists:playlists,id',
        // Tambahkan validasi max kembali agar Laravel tidak memproses file yang lebih dari 1GB
        'attachment' => 'nullable|max:1024000' 
    ]);

        try {
            $attachmentValue = null;

            if ($request->hasFile('attachment')) {
                // Jika input adalah file, simpan ke storage
                $attachmentValue = $request->file('attachment')->store('knowledge', 'public');
            } else {
                // Jika input adalah string (Link YouTube), ambil langsung nilainya
                $attachmentValue = $request->attachment;
            }

            $knowledge = Knowledge::create([
                'title' => $request->title,
                'description' => $request->description,
                'playlist_id' => $request->playlist_id,
                'attachment' => $attachmentValue
            ]);

            return response()->json([
                'message' => 'Data berhasil disimpan',
                'data' => $knowledge
            ], 201);

        } catch (\Exception $e) {
            Log::error("Upload Error: " . $e->getMessage());
            return response()->json(['message' => 'Gagal menyimpan data'], 500);
        }
    }

    /**
     * Ambil detail data.
     */
    public function show($id)
    {
        return response()->json(Knowledge::with('playlist')->findOrFail($id));
    }

    /**
     * Update data (Termasuk penanganan file lama vs link baru).
     */
    public function update(Request $request, $id)
    {
        $knowledge = Knowledge::findOrFail($id);

        ini_set('memory_limit', '512M');
        set_time_limit(300);

        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required',
            'playlist_id' => 'nullable|exists:playlists,id',
            'attachment' => 'nullable' // Aturan 'file' dihapus
        ]);

        try {
            // Update Judul, Deskripsi, dan Playlist
            $knowledge->fill($request->only(['title', 'description', 'playlist_id']));

            if ($request->hasFile('attachment')) {
                // Hapus file lama jika ada (dan bukan link YouTube)
                if ($knowledge->attachment && !filter_var($knowledge->attachment, FILTER_VALIDATE_URL)) {
                    Storage::disk('public')->delete($knowledge->attachment);
                }
                // Simpan file baru
                $knowledge->attachment = $request->file('attachment')->store('knowledge', 'public');
            } elseif ($request->has('attachment')) {
                // Jika input berupa string/link, langsung update field
                // Hapus file lama jika sebelumnya adalah file fisik
                if ($knowledge->attachment && !filter_var($knowledge->attachment, FILTER_VALIDATE_URL)) {
                    Storage::disk('public')->delete($knowledge->attachment);
                }
                $knowledge->attachment = $request->attachment;
            }

            $knowledge->save();

            return response()->json([
                'message' => 'Data berhasil diperbarui',
                'data' => $knowledge
            ]);

        } catch (\Exception $e) {
            Log::error("Update Error: " . $e->getMessage());
            return response()->json(['message' => 'Gagal memperbarui data'], 500);
        }
    }

    /**
     * Hapus data dan bersihkan file jika ada.
     */
    public function destroy($id)
    {
        $knowledge = Knowledge::findOrFail($id);

        // Hanya delete dari storage jika attachment bukan merupakan URL (YouTube)
        if ($knowledge->attachment && !filter_var($knowledge->attachment, FILTER_VALIDATE_URL)) {
            Storage::disk('public')->delete($knowledge->attachment);
        }

        $knowledge->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil dihapus'
        ]);
    }
}