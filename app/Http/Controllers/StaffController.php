<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail; // Tambahkan ini
use Illuminate\Support\Facades\DB;   // Tambahkan ini untuk transaksi
use App\Mail\UserRegisteredMail;      // Tambahkan ini
use Exception;

class StaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with('creator')->where('role', 'admin');

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                    ->orWhere('email', 'like', $search);
            });
        }

        return response()->json($query->latest()->get());
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email',
                'password' => 'required|min:6',
                'phone_number' => 'nullable|string|max:20',
                'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:10240'
            ]);

            // Mulai Transaksi agar jika email gagal, data user dibatalkan (opsional, tapi disarankan)
            DB::beginTransaction();

            $path = $request->hasFile('avatar')
                ? $request->file('avatar')->store('avatars', 'public')
                : null;

            $staff = User::create([
                'name'         => $request->name,
                'email'        => $request->email,
                'password'     => Hash::make($request->password),
                'password_asli' => $request->password, // Simpan password plain jika kolomnya ada
                'phone_number' => $request->phone_number,
                'avatar'       => $path,
                'role'         => 'admin',
                'status'       => 'approved',
                'created_by'   => Auth::id() ?? 1,
            ]);

            // --- PROSES KIRIM EMAIL KE ADMIN BARU ---
            // Mengirim email berisi data user dan password aslinya
            Mail::to($staff->email)->send(new UserRegisteredMail($staff, $request->password));
            
            DB::commit();

            return response()->json([
                'message' => 'Staff Admin berhasil dibuat dan notifikasi email telah dikirim',
                'data' => $staff
            ], 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Data tidak valid',
                'errors'  => $e->errors()
            ], 422);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Gagal menyimpan atau mengirim email',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id): JsonResponse
    {
        try {
            $staff = User::findOrFail($id);

            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users,email,' . $id,
                'phone_number' => 'nullable|string|max:20',
                'avatar' => 'nullable|image|mimes:jpg,jpeg,png|max:2048'
            ]);

            $staff->name = $request->name;
            $staff->email = $request->email;
            $staff->phone_number = $request->phone_number;

            if ($request->hasFile('avatar')) {
                if ($staff->avatar) {
                    Storage::disk('public')->delete($staff->avatar);
                }
                $staff->avatar = $request->file('avatar')->store('avatars', 'public');
            }

            if ($request->filled('password')) {
                $staff->password = Hash::make($request->password);
                $staff->password_asli = $request->password;
                
                // Opsional: Kirim email lagi jika password diubah
                Mail::to($staff->email)->send(new UserRegisteredMail($staff, $request->password));
            }

            $staff->save();

            return response()->json($staff);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Gagal memperbarui data',
                'error'   => $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $staff = User::findOrFail($id);
            if ($staff->avatar) {
                Storage::disk('public')->delete($staff->avatar);
            }
            $staff->delete();

            return response()->json(['message' => 'Staff dihapus']);
        } catch (Exception $e) {
            return response()->json(['message' => 'Gagal menghapus data'], 500);
        }
    }
}