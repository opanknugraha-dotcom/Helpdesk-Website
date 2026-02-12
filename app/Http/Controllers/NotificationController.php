<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $query = Notification::with(['related', 'sender', 'user']);

        // Untuk admin, tampilkan semua notifikasi
        // Untuk user, hanya tampilkan notifikasi mereka
        if ($user->role === 'admin') {
            // Admin bisa lihat semua
            $query->latest();
        } else {
            // User hanya lihat miliknya
            $query->where('user_id', $user->id)->latest();
        }

        // Search
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%")
                  ->orWhereHas('user', function($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  })
                  ->orWhereHas('sender', function($senderQuery) use ($search) {
                      $senderQuery->where('name', 'like', "%{$search}%")
                                  ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Date filter
        if ($request->filled('date_filter')) {
            $now = Carbon::now();
            switch ($request->date_filter) {
                case 'today':
                    $query->whereDate('created_at', $now->toDateString());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [
                        $now->copy()->startOfWeek(),
                        $now->copy()->endOfWeek()
                    ]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', $now->month)
                          ->whereYear('created_at', $now->year);
                    break;
                case 'year':
                    $query->whereYear('created_at', $now->year);
                    break;
            }
        }

        $notifications = $query->paginate(20);

        return response()->json([
            'message' => 'Success',
            'data' => $notifications
        ]);
    }

    public function grouped(Request $request)
    {
        $user = Auth::user();
        
        $query = Notification::query();
        
        if ($user->role === 'user') {
            $query->where('user_id', $user->id);
        }

        // Apply filters
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('message', 'like', "%{$search}%");
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('date_filter')) {
            $now = Carbon::now();
            switch ($request->date_filter) {
                case 'today':
                    $query->whereDate('created_at', $now->toDateString());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [
                        $now->copy()->startOfWeek(),
                        $now->copy()->endOfWeek()
                    ]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', $now->month)
                          ->whereYear('created_at', $now->year);
                    break;
                case 'year':
                    $query->whereYear('created_at', $now->year);
                    break;
            }
        }

        // Group by related_type + related_id + type
        $grouped = $query->selectRaw('
                related_type,
                related_id,
                type,
                MAX(title) as title,
                MAX(message) as latest_message,
                MAX(created_at) as latest_date,
                COUNT(*) as count,
                SUM(CASE WHEN read_at IS NULL THEN 1 ELSE 0 END) as unread_count,
                MAX(CASE WHEN read_at IS NULL THEN 0 ELSE 1 END) as read_status
            ')
            ->groupBy('related_type', 'related_id', 'type')
            ->orderBy('latest_date', 'desc')
            ->get();

        return response()->json([
            'message' => 'Success',
            'data' => $grouped
        ]);
    }

    public function groupDetails(Request $request)
    {
        $user = Auth::user();
        
        $request->validate([
            'related_type' => 'required',
            'related_id' => 'required',
            'type' => 'required'
        ]);

        $query = Notification::where('related_type', $request->related_type)
            ->where('related_id', $request->related_id)
            ->where('type', $request->type);
            
        if ($user->role === 'user') {
            $query->where('user_id', $user->id);
        }
        
        $details = $query->orderBy('created_at', 'desc')->get();

        return response()->json([
            'message' => 'Success',
            'data' => $details
        ]);
    }

    public function show($id)
    {
        $user = Auth::user();
        
        if ($user->role === 'admin') {
            $notification = Notification::with(['user', 'sender', 'related'])->findOrFail($id);
        } else {
            $notification = Notification::forUser($user->id)->with(['sender', 'related'])->findOrFail($id);
        }

        // Mark as read
        if (!$notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json([
            'message' => 'Success',
            'data' => $notification
        ]);
    }

    public function unreadCount()
    {
        $user = Auth::user();

        $count = Notification::where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();

        return response()->json([
            'message' => 'Success',
            'data' => ['count' => $count]
        ]);
    }

    public function markAsRead($id)
    {
        $user = Auth::user();
        
        if ($user->role === 'admin') {
            $notification = Notification::findOrFail($id);
        } else {
            $notification = Notification::forUser($user->id)->findOrFail($id);
        }
        
        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read',
            'data' => $notification
        ]);
    }

    public function markAllAsRead()
    {
        $user = Auth::user();
        
        if ($user->role === 'admin') {
            Notification::unread()->update(['read_at' => now()]);
        } else {
            Notification::forUser($user->id)->unread()->update(['read_at' => now()]);
        }

        return response()->json([
            'message' => 'All notifications marked as read'
        ]);
    }

    public function destroy($id)
    {
        $user = Auth::user();
        
        if ($user->role === 'admin') {
            $notification = Notification::findOrFail($id);
        } else {
            $notification = Notification::forUser($user->id)->findOrFail($id);
        }
        
        $notification->delete();

        return response()->json([
            'message' => 'Notification deleted'
        ]);
    }
}