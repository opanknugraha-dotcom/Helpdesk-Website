<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

            // 1. BUAT NOTIFIKASI UNTUK USER
            $title = $request->status === 'approved' 
                ? 'Akun Anda Telah Diverifikasi' 
                : 'Registrasi Anda Ditolak';
                
            $message = $request->status === 'approved'
                ? 'Selamat! Akun Anda telah diverifikasi dan dapat digunakan untuk login.'
                : 'Mohon maaf, registrasi Anda tidak dapat disetujui saat ini.';

            Notification::create([
                'user_id' => $user->id,
                'sender_id' => Auth::id(),
                'type' => 'verification',
                'title' => $title,
                'message' => $message,
                'related_type' => 'App\Models\User',
                'related_id' => $user->id,
            ]);

            // 2. KIRIM EMAIL KE USER
            try {
                Mail::to($user->email)->send(new UserVerificationStatus($user, $request->status));
                Log::info("✓ Email verifikasi berhasil dikirim ke: " . $user->email);
            } catch (\Exception $mailError) {
                Log::error("✗ Gagal mengirim email verifikasi ke: " . $user->email . " Error: " . $mailError->getMessage());
            }

            // 3. NOTIFIKASI UNTUK ADMIN (HANYA JIKADA STATUS APPROVED)
            if ($request->status === 'approved') {
                $this->notifyAdminsVerificationApproved($user);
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

    /**
     * Notifikasi ke admin saat user berhasil diverifikasi
     */
    private function notifyAdminsVerificationApproved($user)
    {
        $admin = Auth::user(); // Admin yang melakukan verifikasi
        
        // Notifikasi untuk admin lain (selain admin yang melakukan verifikasi)
        $otherAdmins = User::where('role', 'admin')
            ->where('id', '!=', $admin->id)
            ->get();

        foreach ($otherAdmins as $targetAdmin) {
            Notification::create([
                'user_id' => $targetAdmin->id,
                'sender_id' => $admin->id,
                'type' => 'verification_done',
                'title' => 'User Berhasil Diverifikasi',
                'message' => $admin->name . ' telah memverifikasi akun ' . $user->name,
                'related_type' => 'App\Models\User',
                'related_id' => $user->id,
            ]);
        }

        // Kirim email ke ADMIN EMAIL dari env
        try {
            Mail::to(config('mail.admin_notification_email'))
                ->send(new \App\Mail\AdminNotification(
                    'User Berhasil Diverifikasi',
                    $admin->name . ' telah memverifikasi akun ' . $user->name,
                    'verification_done',
                    $user->email,        // TAMBAHKAN
                    $user->name          // TAMBAHKAN
                ));
                
            Log::info("✓ Email notifikasi verifikasi ke admin berhasil dikirim");
        } catch (\Exception $e) {
            Log::error("✗ Email notifikasi verifikasi ke admin gagal: " . $e->getMessage());
        }
    }
}