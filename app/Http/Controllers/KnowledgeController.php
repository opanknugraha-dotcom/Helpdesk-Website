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

        // Fitur Filter berdasarkan Playlist ID (Opsional untuk API)
        if ($request->has('playlist_id') && $request->playlist_id != 'all') {
            $query->where('playlist_id', $request->playlist_id);
        }

        $data = $query->latest()->get();
        return response()->json($data);
    }

    /**
     * Menyimpan data baru (Upload).
     */
    public function store(Request $request)
    {
        ini_set('memory_limit', '512M'); 
        set_time_limit(300); 

        $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'required',
            'playlist_id' => 'nullable|exists:playlists,id', // Validasi playlist_id
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,mp4|max:102400' 
        ]);

        try {
            $filePath = null;
            if ($request->hasFile('attachment')) {
                $filePath = $request->file('attachment')->store('knowledge', 'public');
            }

            $knowledge = Knowledge::create([
                'title' => $request->title,
                'description' => $request->description,
                'playlist_id' => $request->playlist_id, // Simpan playlist_id
                'attachment' => $filePath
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
        // Sertakan data playlist jika diperlukan
        return response()->json(Knowledge::with('playlist')->findOrFail($id));
    }

    /**
     * Update data (Termasuk memindahkan ke Playlist).
     */
    public function update(Request $request, $id)
    {
        $knowledge = Knowledge::findOrFail($id);

        ini_set('memory_limit', '512M');
        set_time_limit(300);

        // Validasi opsional: jika request hanya mengirim playlist_id saja (seperti fitur "Add to Playlist")
        $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required',
            'playlist_id' => 'nullable|exists:playlists,id',
            'attachment' => 'nullable|file|mimes:jpg,jpeg,png,pdf,doc,docx,mp4|max:902400'
        ]);

        try {
            if ($request->hasFile('attachment')) {
                if ($knowledge->attachment) {
                    Storage::disk('public')->delete($knowledge->attachment);
                }
                $knowledge->attachment = $request->file('attachment')->store('knowledge', 'public');
            }

            // Gunakan fill untuk menangani update sebagian atau seluruhnya
            $knowledge->fill($request->only(['title', 'description', 'playlist_id']));
            
            if ($request->hasFile('attachment')) {
                $knowledge->attachment = $knowledge->attachment;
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
     * Hapus data.
     */
    public function destroy($id)
    {
        $knowledge = Knowledge::findOrFail($id);

        if ($knowledge->attachment) {
            Storage::disk('public')->delete($knowledge->attachment);
        }

        $knowledge->delete();

        return response()->json([
            'success' => true,
            'message' => 'Data berhasil dihapus'
        ]);
    }
}