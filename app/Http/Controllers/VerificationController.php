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
    // Menampilkan daftar user yang menunggu verifikasi.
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

    // Memproses verifikasi setuju atau tolak.
        public function verify(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:approved,rejected'
        ]);

        try {
            $user = User::findOrFail($id);

            if ($request->status === 'rejected') {
                // 1. Kirim Email pemberitahuan penolakan sebelum data dihapus
                try {
                    Mail::to($user->email)->send(new UserVerificationStatus($user, 'rejected'));
                } catch (\Exception $mailError) {
                    Log::error("Gagal kirim email penolakan: " . $mailError->getMessage());
                }

                // 2. Hapus data user dari database
                $user->delete();

                return response()->json([
                    'message' => 'User telah ditolak dan data berhasil dihapus dari sistem',
                    'data' => null
                ], 200);
            }

            // --- Logika untuk APPROVED (tetap seperti semula) ---
            $user->status = 'approved';
            $user->save();

            // Buat notifikasi sistem
            Notification::create([
                'user_id' => $user->id,
                'sender_id' => Auth::id(),
                'type' => 'verification',
                'title' => 'Akun Anda Telah Diverifikasi',
                'message' => 'Selamat! Akun Anda telah diverifikasi dan dapat digunakan untuk login.',
                'related_type' => 'App\Models\User',
                'related_id' => $user->id,
            ]);

            // Kirim email persetujuan
            try {
                Mail::to($user->email)->send(new UserVerificationStatus($user, 'approved'));
            } catch (\Exception $mailError) {
                Log::error("Gagal kirim email persetujuan: " . $mailError->getMessage());
            }

            $this->notifyAdminsVerificationApproved($user);

            return response()->json([
                'message' => 'User berhasil disetujui',
                'data' => $user
            ], 200);

        } catch (\Exception $e) {
            Log::error("Error verifikasi user ID {$id}: " . $e->getMessage());
            return response()->json(['message' => 'Terjadi kesalahan server'], 500);
        }
    }

    // Notifikasi ke admin saat user berhasil diverifikasi
    private function notifyAdminsVerificationApproved($user)
    {
        $admin = Auth::user();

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

        // Kirim email ke email admin
        try {
            Mail::to(config('mail.admin_notification_email'))
                ->send(new \App\Mail\AdminNotification(
                    'User Berhasil Diverifikasi',
                    $admin->name . ' telah memverifikasi akun ' . $user->name,
                    'verification_done',
                    $user->email,
                    $user->name
                ));

            Log::info("✓ Email notifikasi verifikasi ke admin berhasil dikirim");
        } catch (\Exception $e) {
            Log::error("✗ Email notifikasi verifikasi ke admin gagal: " . $e->getMessage());
        }
    }
}
