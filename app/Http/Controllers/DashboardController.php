<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    
    public function getStatistics(Request $request)
    {
        try {
            $filter = $request->query('filter', 'month');
            $now = Carbon::now();

            $startDate = match ($filter) {
                'today' => $now->copy()->startOfDay(),
                'week'  => $now->copy()->startOfWeek(),
                'year'  => $now->copy()->startOfYear(),
                default => $now->copy()->startOfMonth(),
            };
            $endDate = $now->copy()->endOfDay();

            $cards = [
                'pending'     => Ticket::where('status', 'pending')->count(),
                'on_progress' => Ticket::where('status', 'on_progress')->count(),
                'resolved'    => Ticket::where('status', 'resolved')->count(),
                'rejected'    => Ticket::where('status', 'rejected')->count(),
                // Pastikan value role di database 'user' dan 'admin' (lowercase)
                'total_user'  => User::where('role', 'user')->count(),
                'total_admin' => User::where('role', 'admin')->count(),
            ];

            return response()->json([
                'status' => 'success',
                'data' => [
                    'cards' => $cards,
                    'filter_applied' => $filter
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}