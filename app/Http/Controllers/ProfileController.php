<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserResource;
use App\Models\User;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    public function show()
    {
        try {
            /** @var User $user */
            $user = Auth::user();

            return response()->json([
                'message' => 'Profile berhasil diambil',
                'data' => new UserResource($user)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone_number' => 'required|string|min:10|max:20',
            'password' => 'nullable|string|min:6|confirmed',
            'avatar' => 'nullable|image|mimes:webp,jpeg,png,jpg,gif|max:10240',
            'remove_avatar' => 'nullable',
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

            // Update password if provided
            if ($request->filled('password')) {
                $user->password = Hash::make($request->password);
                $user->password_asli = $request->password;
            }

            // Handle avatar removal - cek jika remove_avatar bernilai '1' atau true
            if ($request->has('remove_avatar') && ($request->remove_avatar === '1' || $request->remove_avatar === true || $request->remove_avatar === 'true')) {
                if ($user->avatar) {
                    Storage::disk('public')->delete('avatars/' . $user->avatar);
                    $user->avatar = null;
                }
            }
            // Handle avatar upload (hanya jika tidak remove dan ada file)
            elseif ($request->hasFile('avatar')) {
                // Delete old avatar if exists
                if ($user->avatar) {
                    Storage::disk('public')->delete('avatars/' . $user->avatar);
                }

                $avatar = $request->file('avatar');
                $avatarName = time() . '_' . $user->id . '.' . $avatar->getClientOriginalExtension();
                $avatar->storeAs('avatars', $avatarName, 'public');
                $user->avatar = $avatarName;
            }

            $user->save();

            return response()->json([
                'message' => 'Profile berhasil diupdate',
                'data' => new UserResource($user)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateAvatar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'avatar' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            /** @var User $user */
            $user = Auth::user();

            // Delete old avatar if exists
            if ($user->avatar) {
                Storage::disk('public')->delete('avatars/' . $user->avatar);
            }

            $avatar = $request->file('avatar');
            $avatarName = time() . '_' . $user->id . '.' . $avatar->getClientOriginalExtension();
            $avatar->storeAs('avatars', $avatarName, 'public');
            
            $user->avatar = $avatarName;
            $user->save();

            return response()->json([
                'message' => 'Avatar berhasil diupdate',
                'data' => new UserResource($user)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function deleteAvatar()
    {
        try {
            /** @var User $user */
            $user = Auth::user();

            if ($user->avatar) {
                Storage::disk('public')->delete('avatars/' . $user->avatar);
                $user->avatar = null;
                $user->save();
            }

            return response()->json([
                'message' => 'Avatar berhasil dihapus',
                'data' => new UserResource($user)
            ], 200);
        } catch (Exception $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}