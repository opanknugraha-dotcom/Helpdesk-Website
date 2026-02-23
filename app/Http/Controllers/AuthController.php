<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterStoreRequest;
use App\Http\Resources\UserResource;
use App\Mail\AdminNotification;
use App\Mail\PasswordResetLink;
use App\Mail\PasswordChangedNotification;
use App\Models\Notification;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;


class AuthController extends Controller
{
    public function login(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'password' => 'required',
                'login_type' => 'required|in:user,admin'
            ]);

            if (!Auth::guard('web')->attempt($request->only('email', 'password'))) {
                return response()->json([
                    'message' => 'Email atau password salah',
                    'data' => null
                ], 401);
            }

            /** @var \App\Models\User $user */
            $user = Auth::user();

            $loginType = $request->input('login_type');

            if ($loginType === 'user' && $user->role === 'admin') {
                Auth::logout();
                return response()->json([
                    'message' => 'Akun Anda adalah admin, silahkan login di form login sebagai admin',
                    'data' => null
                ], 403);
            }

            if ($loginType === 'admin' && $user->role === 'user') {
                Auth::logout();
                return response()->json([
                    'message' => 'Anda adalah user, silahkan login di form login sebagai user',
                    'data' => null
                ], 403);
            }

            if ($user->role === 'user') {
                if ($user->status === 'pending') {
                    Auth::logout();
                    return response()->json([
                        'message' => 'Menunggu status verifikasi akun Anda',
                        'data' => null
                    ], 403);
                }

                if ($user->status === 'rejected') {
                    Auth::logout();
                    return response()->json([
                        'message' => 'Akun Anda ditolak verifikasinya oleh admin',
                        'data' => null
                    ], 403);
                }
            }

            $token = $user->createToken('auth_token')->plainTextToken;

            return response()->json([
                'message' => 'Login Berhasil',
                'data' => [
                    'token' => $token,
                    'user' => new UserResource($user),
                    'redirect' => $user->role === 'admin'
                        ? '/admin/dashboard'
                        : '/user/dashboard',
                ]
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function me()
    {
        try {
            $user = Auth::user();

            return response()->json([
                'message' => 'Profile User Berhasil Diambil',
                'data' => new UserResource($user)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function logout()
    {
        try {
            /** @var \App\Models\User $user */
            $user = Auth::user();

            /** @var \Laravel\Sanctum\PersonalAccessToken|null $token */
            $token = $user->currentAccessToken();

            if ($token) {
                $token->delete();
            }

            return response()->json([
                'message' => 'Logout berhasil',
                'data' => null
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function register(RegisterStoreRequest $request)
    {
        DB::beginTransaction();

        try {
            $data = $request->validated();

            $user = new User;
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->phone_number = $data['phone_number'];
            $user->password = Hash::make($data['password']);
            $user->password_asli = $data['password'];
            $user->role = 'user';
            $user->status = 'pending';
            $user->save();

            $token = $user->createToken('auth_token')->plainTextToken;

            $firstAdmin = User::where('role', 'admin')->first();
            if ($firstAdmin) {
                Notification::create([
                    'user_id'   => $firstAdmin->id,
                    'sender_id' => $user->id,
                    'type'      => 'new_user',
                    'title'     => 'User Baru Mendaftar',
                    'message'   => $user->name . ' mendaftar dan menunggu verifikasi',
                    'related_type' => 'App\Models\User',
                    'related_id'   => $user->id,
                ]);
            }

            try {
                if (config('mail.admin_notification_email')) {
                    $adminEmail = config('mail.admin_notification_email');

                    Mail::mailer('smtp')
                        ->send(
                            (new AdminNotification(
                                'User Baru Mendaftar',
                                $user->name . ' (' . $user->email . ') mendaftar dan menunggu verifikasi',
                                'new_user'
                            ))->from(config('mail.from.address'), config('mail.from.name'))
                                ->to($adminEmail)
                                ->replyTo($user->email, $user->name)
                        );
                }
            } catch (\Exception $mailError) {
                Log::error('Gagal mengirim email notifikasi admin: ' . $mailError->getMessage());
            }

            DB::commit();

            return response()->json([
                'message' => 'Registrasi berhasil. Silakan tunggu verifikasi dari admin.',
                'data' => [
                    'token' => $token,
                    'user' => new UserResource($user)
                ]
            ], 201);
        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Register Error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Terjadi kesalahan saat registrasi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    // ─────────────────────────────────────────────────────────────────────────
    // FORGOT PASSWORD
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Step 1: User submits email → generate token → send reset link via email
     * Always returns 200 (generic message) to prevent email enumeration.
     */
    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();

        // Selalu kembalikan pesan generik untuk keamanan (mencegah email enumeration)
        if (!$user) {
            return response()->json([
                'message' => 'Jika email terdaftar, kami telah mengirimkan link reset password.'
            ], 200);
        }

        // Generate token yang aman
        $plainToken = Str::random(64);
        $hashedToken = Hash::make($plainToken);

        // Simpan / perbarui token di tabel password_reset_tokens
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => $hashedToken,
                'created_at' => Carbon::now()
            ]
        );

        // Buat link reset
        $resetUrl = config('app.frontend_url') . '/auth/reset-password'
            . '?token=' . $plainToken
            . '&email=' . urlencode($request->email);

        // Kirim email ke user
        try {
            Mail::to($user->email)->send(new PasswordResetLink($user, $resetUrl));
            Log::info("Email reset password dikirim ke: {$user->email}");
        } catch (\Exception $mailError) {
            Log::error('Gagal mengirim email reset password: ' . $mailError->getMessage());
        }

        return response()->json([
            'message' => 'Jika email terdaftar, kami telah mengirimkan link reset password.'
        ], 200);
    }

    // ─────────────────────────────────────────────────────────────────────────
    // RESET PASSWORD
    // ─────────────────────────────────────────────────────────────────────────

    /**
     * Step 2: User submits new password with token
     * - Validates token & expiry
     * - Updates password (hash) and password_asli (plain)
     * - Sends notification to user (in-app + email)
     * - Sends notification to admins (in-app + email)
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'email'                 => 'required|email',
            'token'                 => 'required|string',
            'password'              => 'required|min:8|confirmed',
        ]);

        // Cari record token
        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        // Validasi token
        if (!$reset || !Hash::check($request->token, $reset->token)) {
            return response()->json([
                'message' => 'Token tidak valid atau sudah digunakan.'
            ], 400);
        }

        // Validasi kedaluwarsa (60 menit)
        if (Carbon::parse($reset->created_at)->addMinutes(60)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();
            return response()->json([
                'message' => 'Link reset password sudah kedaluwarsa. Silakan minta link baru.'
            ], 400);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Pengguna tidak ditemukan.'
            ], 404);
        }

        DB::beginTransaction();

        try {
            // Update password (hash) dan password_asli (plain text)
            $user->password      = Hash::make($request->password);
            $user->password_asli = $request->password;
            $user->save();

            // Hapus token setelah digunakan (one-time use)
            DB::table('password_reset_tokens')->where('email', $request->email)->delete();

            // Revoke semua token aktif user (security: paksa login ulang di semua device)
            $user->tokens()->delete();

            // ── Notifikasi in-app untuk USER ──────────────────────────────────
            Notification::create([
                'user_id'      => $user->id,
                'sender_id'    => null,
                'type'         => 'password_changed',
                'title'        => 'Password Berhasil Diubah',
                'message'      => 'Kata sandi akun Anda berhasil diperbarui pada ' . Carbon::now()->format('d M Y, H:i') . '. Jika bukan Anda yang melakukan ini, segera hubungi admin.',
                'related_type' => 'App\Models\User',
                'related_id'   => $user->id,
            ]);

            // ── Notifikasi in-app untuk semua ADMIN ───────────────────────────
            $firstAdmin = User::where('role', 'admin')->first();
            if ($firstAdmin) {
                Notification::create([
                    'user_id'      => $firstAdmin->id,
                    'sender_id'    => $user->id,
                    'type'         => 'password_changed',
                    'title'        => 'Password Pengguna Diubah',
                    'message'      => $user->name . ' (' . $user->email . ') berhasil mengubah kata sandinya pada ' . Carbon::now()->format('d M Y, H:i') . '.',
                    'related_type' => 'App\Models\User',
                    'related_id'   => $user->id,
                ]);
            }

            DB::commit();

            // ── Email ke USER ──────────────────────────────────────────────────
            try {
                Mail::to($user->email)->send(new PasswordChangedNotification($user, 'user'));
                Log::info("Email konfirmasi perubahan password dikirim ke user: {$user->email}");
            } catch (\Exception $mailError) {
                Log::error('Gagal mengirim email ke user: ' . $mailError->getMessage());
            }

            // ── Email ke ADMIN ─────────────────────────────────────────────────
            try {
                if (config('mail.admin_notification_email')) {
                    $adminEmail = config('mail.admin_notification_email');
                    Mail::to($adminEmail)->send(new PasswordChangedNotification($user, 'admin'));
                    Log::info("Email notifikasi perubahan password dikirim ke admin: {$adminEmail}");
                }
            } catch (\Exception $mailError) {
                Log::error('Gagal mengirim email ke admin: ' . $mailError->getMessage());
            }

            return response()->json([
                'message' => 'Password berhasil diubah. Silakan login dengan password baru Anda.'
            ], 200);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('Reset Password Error: ' . $e->getMessage());

            return response()->json([
                'message' => 'Terjadi kesalahan saat mereset password.',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function checkVerificationStatus()
    {
        $user = Auth::user();

        return response()->json([
            'message' => 'Success',
            'data' => [
                'status' => $user->status,
                'role'   => $user->role
            ]
        ]);
    }
}