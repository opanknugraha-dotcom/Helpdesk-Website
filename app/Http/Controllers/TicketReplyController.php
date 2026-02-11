<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use App\Mail\TicketReplyNotification;

class TicketReplyController extends Controller
{
    public function store(Request $request, $ticketId)
    {
        $request->validate(['content' => 'required|string']);

        // 1. Ambil Tiket
        $ticket = Ticket::where('code', $ticketId)->firstOrFail();

        // 2. Simpan Balasan
        $reply = TicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => Auth::id(),
            'content' => $request->content,
        ]);

        // 3. DEBUG: Cek siapa yang lagi login & siapa pemilik tiket
        $adminName = Auth::user()->name;
        $userTarget = User::find($ticket->user_id);

        Log::info("DEBUG: Pengirim balasan adalah " . Auth::user()->role);

        // KIRIM EMAIL TANPA CEK ROLE (Untuk Tes)
        if ($userTarget && $userTarget->email) {
            try {
                Log::info("Mencoba kirim email ke: " . $userTarget->email);
                
                Mail::to($userTarget->email)->send(
                    new TicketReplyNotification($ticket, $reply, $adminName)
                );
                
                Log::info("STATUS: Berhasil dipicu ke Laravel Mailer.");
            } catch (\Exception $e) {
                Log::error("STATUS: GAGAL TOTAL! Pesan: " . $e->getMessage());
            }
        } else {
            Log::warning("STATUS: GAGAL karena email user tidak ditemukan.");
        }

        return response()->json($reply->load('user'), 201);
    }
}