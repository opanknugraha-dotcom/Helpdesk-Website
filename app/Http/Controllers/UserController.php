<?php

namespace App\Http\Controllers;

use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB; // Tambahkan ini untuk transaksi database
use App\Mail\UserRegisteredMail;

class UserController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = User::with('creator')
                ->where('role', 'user')
                ->where('status', 'approved');

            if ($request->has('search') && $request->search != '') {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone_number', 'like', "%{$search}%");
                });
            }

            $users = $query->orderBy('created_at', 'desc')->get();

            return response()->json([
                'message' => 'Data users berhasil diambil',
                'data' => $users->map(function ($user) {
                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'phone_number' => $user->phone_number,
                        'password_asli' => $user->password_asli,
                        'role' => $user->role,
                        'status' => $user->status,
                        'created_at' => $user->created_at,
                        'updated_at' => $user->updated_at,
                        'created_by' => $user->creator
                            ? [
                                'id' => $user->creator->id,
                                'name' => $user->creator->name,
                            ]
                            : null,
                    ];
                })
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan sistem',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone_number' => 'required|string|min:10|max:20',
            'password' => 'required|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        // Mulai Transaksi Database
        DB::beginTransaction();

        try {
            $user = new User;
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone_number = $request->phone_number;
            $user->password = Hash::make($request->password);
            $user->password_asli = $request->password;
            $user->role = 'user';
            $user->status = 'approved';
            $user->created_by = Auth::id();
            $user->save();

            // PROSES PENGIRIMAN EMAIL
            // Jika ini gagal, catch akan menangkapnya dan membatalkan (rollback) pembuatan user
            Mail::to($user->email)->send(new UserRegisteredMail($user, $request->password));

            // Jika sampai sini tidak ada error, simpan permanen ke DB
            DB::commit();

            return response()->json([
                'message' => 'User berhasil ditambahkan dan email notifikasi telah dikirim',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone_number' => $user->phone_number,
                    'role' => $user->role,
                    'status' => $user->status,
                    'created_at' => $user->created_at,
                    'created_by' => Auth::user()->name ?? 'System',
                ]
            ], 201);

        } catch (Exception $e) {
            // Batalkan semua perubahan di database jika terjadi error (DB atau Mail)
            DB::rollBack();

            return response()->json([
                'message' => 'Gagal mendaftarkan user. Pastikan koneksi internet/SMTP benar.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        $user = User::where('role', 'user')->find($id);

        if (!$user) {
            return response()->json([
                'message' => 'User tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $id,
            'phone_number' => 'required|string|min:10|max:20',
            'password' => 'nullable|string|min:6',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $user->name = $request->name;
            $user->email = $request->email;
            $user->phone_number = $request->phone_number;

            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
                $user->password_asli = $request->password;
            }

            $user->save();

            return response()->json([
                'message' => 'User berhasil diupdate',
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'status' => $user->status,
                ]
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Gagal update user',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        try {
            $user = User::where('role', 'user')->find($id);

            if (!$user) {
                return response()->json(['message' => 'User tidak ditemukan'], 404);
            }

            if ($user->id === Auth::id()) {
                return response()->json(['message' => 'Tidak dapat menghapus diri sendiri'], 403);
            }

            $user->delete();

            return response()->json(['message' => 'User berhasil dihapus'], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Gagal menghapus user',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}