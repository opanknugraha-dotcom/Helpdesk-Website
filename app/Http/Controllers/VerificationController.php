<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\UserVerificationStatus;

class VerificationController extends Controller
{
    /**
     * Menampilkan daftar user yang menunggu verifikasi.
     */
    public function index()
    {
        $pendingUsers = User::where('status', 'pending')
            ->where('role', 'user')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'message' => 'Success',
            'data' => $pendingUsers
        ], 200);
    }

    /**
     * Memproses verifikasi setuju atau tolak.
     */
    public function verify(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected'
        ]);

        try {
            $user = User::findOrFail($id);
            
            // Simpan status baru
            $user->status = $request->status;
            $user->save();

            // KIRIM EMAIL NOTIFIKASI
            // Menggunakan send() agar langsung terkirim & bisa dipantau errornya
            try {
                Mail::to($user->email)->send(new UserVerificationStatus($user, $request->status));
            } catch (\Exception $mailError) {
                // Log jika email gagal agar proses database tetap sukses
                Log::error("Gagal mengirim email verifikasi ke: " . $user->email . " Error: " . $mailError->getMessage());
            }

            return response()->json([
                'message' => 'User berhasil di' . ($request->status === 'approved' ? 'setujui' : 'tolak'),
                'data' => $user
            ], 200);

        } catch (\Exception $e) {
            Log::error("Error pada proses verifikasi user ID {$id}: " . $e->getMessage());
            
            return response()->json([
                'message' => 'Terjadi kesalahan pada server',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}