<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketReply;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TicketReplyController extends Controller
{
    public function store(Request $request, $ticketId)
    {
        $request->validate([
            'content' => 'required|string',
        ]);

        $ticket = Ticket::where('code', $ticketId)->firstOrFail();

        // Cek permission user
        if (Auth::user()->role === 'user' && $ticket->user_id !== Auth::id()) {
            return response()->json([
                'message' => 'Tidak diizinkan membalas tiket ini'
            ], 403);
        }

        // Buat reply
        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'content' => $request->content,
        ]);

        if (Auth::user()->role === 'admin') {
            $ticket->completed_by = Auth::id();
            $ticket->save();
        }

        return response()->json($reply, 201);
    }
}
