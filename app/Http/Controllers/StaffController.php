<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Exception;

class StaffController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        // Menggunakan with('creator') untuk mengambil nama pembuat
        $query = User::with('creator')->where('role', 'admin');

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function($q) use ($search) {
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

            $path = $request->hasFile('avatar') 
                ? $request->file('avatar')->store('avatars', 'public') 
                : null;

            $staff = User::create([
                'name'         => $request->name,
                'email'        => $request->email,
                'password'     => Hash::make($request->password),
                'phone_number' => $request->phone_number,
                'avatar'       => $path,
                'role'         => 'admin',
                'status'       => 'approved',    
                'created_by'   => Auth::id() ?? 1, 
            ]);

            return response()->json($staff, 201);

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Data tidak valid',
                'errors'  => $e->errors()
            ], 422);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Gagal menyimpan ke database',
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