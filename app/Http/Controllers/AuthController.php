<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterStoreRequest;
use App\Http\Resources\UserResource;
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

            // Buat user baru
            $user = new User;
            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->phone_number = $data['phone_number'];
            $user->password = Hash::make($data['password']);
            $user->password_asli = $data['password'];
            $user->role = 'user';
            $user->status = 'pending';
            $user->save();

            // BUAT TOKEN UNTUK USER
            $token = $user->createToken('auth_token')->plainTextToken;

            // Buat notifikasi untuk semua admin
            $admins = User::where('role', 'admin')->get();

            foreach ($admins as $admin) {
                \App\Models\Notification::create([
                    'user_id' => $admin->id,
                    'sender_id' => $user->id,
                    'type' => 'new_user',
                    'title' => 'User Baru Mendaftar',
                    'message' => $user->name . ' mendaftar dan menunggu verifikasi',
                    'related_type' => 'App\Models\User',
                    'related_id' => $user->id,
                ]);
            }

            // Kirim email ke admin dengan reply-to email user
            try {
                if (config('mail.admin_notification_email')) {
                    $adminEmail = config('mail.admin_notification_email');
                    
                    Mail::mailer('smtp')
                        ->send(
                            (new \App\Mail\AdminNotification(
                                'User Baru Mendaftar',
                                $user->name . ' (' . $user->email . ') mendaftar dan menunggu verifikasi',
                                'new_user'
                            ))->from(config('mail.from.address'), config('mail.from.name'))
                            ->to($adminEmail)
                            ->replyTo($user->email, $user->name)
                        );
                        
                    Log::info("✓ Email notifikasi user baru berhasil dikirim ke: " . $adminEmail);
                }
            } catch (\Exception $mailError) {
                Log::error('✗ Gagal mengirim email notifikasi admin: ' . $mailError->getMessage());
            }

            DB::commit();

            return response()->json([
                'message' => 'Registrasi berhasil. Silakan tunggu verifikasi dari admin.',
                'data' => [
                    'token' => $token,  // TAMBAHKAN TOKEN!
                    'user' => new UserResource($user)
                ]
            ], 201);

        } catch (Exception $e) {
            DB::rollBack();
            
            Log::error('Register Error: ' . $e->getMessage());
            Log::error('File: ' . $e->getFile());
            Log::error('Line: ' . $e->getLine());
            
            return response()->json([
                'message' => 'Terjadi kesalahan saat registrasi',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function forgotPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        $user = User::where('email', $request->email)->first();

        if (!$user) {
            return response()->json([
                'message' => 'Email tidak ditemukan'
            ], 404);
        }

        $token = Str::random(64);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $request->email],
            [
                'token' => Hash::make($token),
                'created_at' => Carbon::now()
            ]
        );

        return response()->json([
            'message' => 'Token reset password berhasil dibuat',
            'data' => [
                'token' => $token
            ]
        ], 200);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'token' => 'required',
            'password' => 'required|min:8|confirmed'
        ]);

        $reset = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->first();

        if (!$reset || !Hash::check($request->token, $reset->token)) {
            return response()->json([
                'message' => 'Token tidak valid'
            ], 400);
        }

        if (Carbon::parse($reset->created_at)->addMinutes(30)->isPast()) {
            return response()->json([
                'message' => 'Token sudah kadaluarsa'
            ], 400);
        }

        User::where('email', $request->email)->update([
            'password' => Hash::make($request->password)
        ]);

        DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->delete();

        return response()->json([
            'message' => 'Password berhasil direset'
        ], 200);
    }

    public function checkVerificationStatus()
    {
        $user = Auth::user();
        
        return response()->json([
            'message' => 'Success',
            'data' => [
                'status' => $user->status,
                'role' => $user->role
            ]
        ]);
    }
}