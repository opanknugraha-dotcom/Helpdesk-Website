<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\NotificationRead; // tabel pivot read_at per admin (lihat catatan di bawah)
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Ambil semua user_id admin untuk query notifikasi bersama.
     * Semua notifikasi yang user_id-nya adalah admin, tampil ke semua admin.
     */
    private function adminUserIds(): array
    {
        return User::where('role', 'admin')->pluck('id')->toArray();
    }

    public function index(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            // Semua admin lihat semua notifikasi yang ditujukan ke admin manapun
            $adminIds = $this->adminUserIds();
            $query = Notification::with(['related', 'sender', 'user'])
                ->whereIn('user_id', $adminIds);
        } else {
            // User biasa hanya lihat notifikasi miliknya
            $query = Notification::with(['related', 'sender', 'user'])
                ->where('user_id', $user->id);
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhereHas('sender', function ($sq) use ($search) {
                        $sq->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by type
        if ($request->filled('type')) {
            if ($request->type === 'pendaftaran_verifikasi') {
                $query->whereIn('type', ['new_user', 'verification']);
            } else {
                $query->where('type', $request->type);
            }
        }

        // Date filter
        if ($request->filled('date_filter')) {
            $now = Carbon::now();
            match ($request->date_filter) {
                'today' => $query->whereDate('created_at', $now->toDateString()),
                'week'  => $query->whereBetween('created_at', [
                    $now->copy()->startOfWeek(),
                    $now->copy()->endOfWeek(),
                ]),
                'month' => $query->whereMonth('created_at', $now->month)
                                  ->whereYear('created_at', $now->year),
                'year'  => $query->whereYear('created_at', $now->year),
                default => null,
            };
        }

        $notifications = $query->latest()->paginate($request->per_page ?? 20);

        return response()->json([
            'message' => 'Success',
            'data'    => $notifications,
        ]);
    }

    public function stats(Request $request)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $adminIds  = $this->adminUserIds();
            $baseQuery = Notification::whereIn('user_id', $adminIds);
        } else {
            $baseQuery = Notification::where('user_id', $user->id);
        }

        $total  = (clone $baseQuery)->count();
        $read   = (clone $baseQuery)->whereNotNull('read_at')->count();
        $unread = (clone $baseQuery)->whereNull('read_at')->count();

        return response()->json([
            'message' => 'Success',
            'data'    => compact('total', 'read', 'unread'),
        ]);
    }

    public function show($id)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $adminIds = $this->adminUserIds();
            $notification = Notification::whereIn('user_id', $adminIds)
                ->with(['user', 'sender', 'related'])
                ->findOrFail($id);
        } else {
            $notification = Notification::where('user_id', $user->id)
                ->with(['sender', 'related', 'user'])
                ->findOrFail($id);
        }

        // Hapus pengecekan user_id === auth id, langsung tandai terbaca
        if (!$notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json([
            'message' => 'Success',
            'data'    => $notification,
        ]);
    }

    public function unreadCount()
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $adminIds = $this->adminUserIds();
            $count    = Notification::whereIn('user_id', $adminIds)
                            ->whereNull('read_at')
                            ->count();
        } else {
            $count = Notification::where('user_id', $user->id)
                        ->whereNull('read_at')
                        ->count();
        }

        return response()->json([
            'message' => 'Success',
            'data'    => ['count' => $count],
        ]);
    }

    public function markAsRead($id)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $adminIds     = $this->adminUserIds();
            $notification = Notification::whereIn('user_id', $adminIds)->findOrFail($id);
        } else {
            $notification = Notification::where('user_id', $user->id)->findOrFail($id);
        }

        // Hapus pengecekan user_id === auth id
        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read',
            'data'    => $notification,
        ]);
    }

    public function markAllAsRead()
    {
        $user = Auth::user();

        // Hanya tandai notifikasi milik akun sendiri
        Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return response()->json([
            'message' => 'All notifications marked as read',
        ]);
    }

    public function destroy($id)
    {
        $user = Auth::user();

        if ($user->role === 'admin') {
            $adminIds     = $this->adminUserIds();
            $notification = Notification::whereIn('user_id', $adminIds)->findOrFail($id);
        } else {
            $notification = Notification::where('user_id', $user->id)->findOrFail($id);
        }

        $notification->delete();

        return response()->json(['message' => 'Notification deleted']);
    }
}