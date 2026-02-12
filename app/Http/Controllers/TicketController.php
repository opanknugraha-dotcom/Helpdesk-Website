<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Http\Requests\TicketReplyStoreRequest;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Resources\TicketResource;
use App\Models\Attachment;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\User;
use App\Models\Notification;
use Carbon\Carbon;
use Illuminate\Http\Request;

class TicketController extends Controller
{
    public function index(Request $request)
    {
        try {
            $user = Auth::user();
            
            $query = Ticket::with(['user', 'completedBy', 'ticketReplies.user'])
                 ->orderBy('created_at', 'desc');

            if ($request->search) {
                $query->where(function ($q) use ($request) {
                    $q->where('code', 'like', '%' . $request->search . '%')
                    ->orWhere('title', 'like', '%' . $request->search . '%');
                });
            }

            if ($request->status) $query->where('status', $request->status);
            if ($request->priority) $query->where('priority', $request->priority);

            if ($request->filled('start_date') && $request->filled('end_date')) {
                $query->whereBetween('created_at', [
                    Carbon::parse($request->start_date)->startOfDay(),
                    Carbon::parse($request->end_date)->endOfDay(),
                ]);
            }

            if ($user->role === 'user') {
                $query->where('user_id', $user->id);
            }

            if ($request->filled('date')) {
                $now = Carbon::now();

                switch ($request->date) {
                    case 'today':
                        $query->whereDate('created_at', $now->toDateString());
                        break;
                    case 'week':
                        $query->whereBetween('created_at', [
                            $now->copy()->startOfWeek(),
                            $now->copy()->endOfWeek(),
                        ]);
                        break;
                    case 'month':
                        $query->whereMonth('created_at', $now->month)
                            ->whereYear('created_at', $now->year);
                        break;
                }
            }

            $tickets = $query->get();

            return response()->json([
                'message' => 'Success',
                'data' => TicketResource::collection($tickets),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error di Backend',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function show($code)
    {
        try {
            $user = Auth::user();

            $ticket = Ticket::with([
                'ticketReplies.user',
                'ticketReplies.attachments',   
                'user',                 
                'completedBy',         
            ])->where('code', $code)->first();

            if (!$ticket) {
                return response()->json([
                    'message' => 'Tiket tidak ditemukan',
                ], 404);
            }

            if ($user->role === 'user' && $ticket->user_id !== $user->id) {
                return response()->json([
                    'message' => 'Anda tidak diperbolehkan mengakses tiket ini',
                ], 403);
            }

            return response()->json([
                'message' => 'Tiket Berhasil Ditampilkan',
                'data' => new TicketResource($ticket),
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Terjadi Kesalahan',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ], 500);
        }
    }

    public function store(TicketStoreRequest $request)
    {
        $user = Auth::user();

        DB::beginTransaction();

        try {
            $ticket = new Ticket();
            $ticket->user_id = $user->id;
            $ticket->code = 'TIC-' . rand(10000, 99999);
            $ticket->title = $request->title;
            $ticket->description = $request->description;
            $ticket->priority = $request->priority;
            $ticket->status = 'pending';
            $ticket->save();

            $attachments = [];

            // Jika ada attachment, buat reply pertama
            if ($request->hasFile('attachments')) {
                $reply = TicketReply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'content' => 'Lampiran tiket baru',
                ]);

                foreach ($request->file('attachments') as $file) {
                    $filePath = $file->store('attachments', 'public');

                    $attachment = $reply->attachments()->create([
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'file_type' => $file->getClientOriginalExtension(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                    
                    $attachments[] = [
                        'id' => $attachment->id,
                        'file_name' => $attachment->file_name,
                        'file_path' => $attachment->file_path,
                        'file_type' => $attachment->file_type,
                        'mime_type' => $attachment->mime_type,
                        'file_size' => $attachment->file_size,
                    ];
                }
            }

            // Notify admin (HANYA JIKA USER YANG BUAT)
            if ($user->role === 'user') {
                $this->notifyAdminsNewTicket($ticket, $user, $attachments);
            }

            DB::commit();

            $ticket->load(['user', 'completedBy', 'ticketReplies.user', 'ticketReplies.attachments']);

            return response()->json([
                'message' => 'Tiket berhasil ditambahkan',
                'data' => new TicketResource($ticket),
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();

            Log::error('Store Ticket Error', [
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            return response()->json([
                'message' => 'Gagal membuat tiket',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateStatus(Request $request, $code)
    {
        $request->validate([
            'status' => 'required|in:on_progress,resolved,rejected'
        ]);

        try {
            $ticket = Ticket::where('code', $code)->firstOrFail();
            $user = Auth::user();

            DB::table('tickets')
                ->where('id', $ticket->id)
                ->update([
                    'status' => $request->status,
                    'completed_by' => $user->role === 'admin' ? $user->id : $ticket->completed_by,
                    'completed_at' => ($request->status === 'resolved') ? now() : null,
                    'updated_at' => now()
                ]);

            $ticket->refresh();
            $ticket->load(['user', 'completedBy', 'ticketReplies.user']);

            // KIRIM NOTIFIKASI DAN EMAIL KE USER
            if ($ticket->user && $ticket->user->email) {
                // Buat notifikasi untuk user
                Notification::create([
                    'user_id' => $ticket->user_id,
                    'sender_id' => $user->id,
                    'type' => 'ticket_status',
                    'title' => 'Update Status Tiket #' . $ticket->code,
                    'message' => 'Status tiket Anda telah diubah menjadi: ' . $this->getStatusLabel($request->status),
                    'related_type' => 'App\Models\Ticket',
                    'related_id' => $ticket->id,
                ]);

                // Kirim email ke user
                try {
                    Mail::to($ticket->user->email)->send(new \App\Mail\TicketStatusUpdated($ticket));
                    Log::info("✓ Email status update berhasil dikirim ke: " . $ticket->user->email);
                } catch (\Exception $e) {
                    Log::error('✗ Email status update gagal: ' . $e->getMessage());
                }
            }

            return response()->json([
                'message' => 'Status berhasil diperbarui',
                'data' => new TicketResource($ticket),
            ], 200);

        } catch (\Exception $e) {
            Log::error('Update Status Failed', [
                'error' => $e->getMessage(),
                'code' => $code,
                'status' => $request->status
            ]);
            
            return response()->json([
                'message' => 'Gagal update status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function storeReply(TicketReplyStoreRequest $request, $code)
    {
        $user = Auth::user();
        DB::beginTransaction();

        try {
            $ticket = Ticket::where('code', $code)
                ->with('user')
                ->firstOrFail();
                
            $oldStatus = $ticket->status;

            if (empty($request->content) && !$request->hasFile('attachments')) {
                return response()->json(['message' => 'Silakan isi pesan atau lampirkan file'], 422);
            }

            $reply = TicketReply::create([
                'ticket_id' => $ticket->id,
                'user_id' => $user->id,
                'content' => $request->content ?? ''
            ]);

            $attachments = [];

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $filePath = $file->store('attachments', 'public');
                    $attachment = $reply->attachments()->create([
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'file_type' => $file->getClientOriginalExtension(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                    
                    $attachments[] = [
                        'id' => $attachment->id,
                        'file_name' => $attachment->file_name,
                        'file_path' => $attachment->file_path,
                        'file_type' => $attachment->file_type,
                        'mime_type' => $attachment->mime_type,
                        'file_size' => $attachment->file_size,
                    ];
                }
            }

            // Update status jika admin memilih
            $statusChanged = false;
            if ($user->role === 'admin' && $request->filled('status')) {
                if ($oldStatus !== $request->status) {
                    $statusChanged = true;
                }
                $ticket->status = $request->status;
                $ticket->completed_by = $user->id;
                $ticket->completed_at = $request->status === 'resolved' ? now() : null;
                $ticket->save();
            }

            DB::commit();

            // Load semua relasi untuk response
            $ticket->load(['user', 'completedBy', 'ticketReplies.user', 'ticketReplies.attachments']);

            // === KIRIM NOTIFIKASI & EMAIL ===
            
            // JIKA USER YANG REPLY
            if ($user->role === 'user') {
                // 1. Notifikasi ke Admin (Website + Email) - DENGAN TARGET ADMIN YANG MENANGANI TIKET
                $this->notifyAdminsTicketReply($ticket, $reply, $user, $attachments);
            }
            
            // JIKA ADMIN YANG REPLY
            if ($user->role === 'admin' && $ticket->user && $ticket->user->email) {
                // 1. Notifikasi ke USER (pemilik tiket) - DENGAN LAMPIRAN
                $notification = Notification::create([
                    'user_id' => $ticket->user_id,
                    'sender_id' => $user->id,
                    'type' => 'ticket_reply',
                    'title' => 'Balasan Baru untuk Tiket #' . $ticket->code,
                    'message' => $reply->content,
                    'attachments' => $attachments,
                    'related_type' => 'App\Models\Ticket',
                    'related_id' => $ticket->id,
                ]);

                // 2. Email notifikasi REPLY ke User (DENGAN LAMPIRAN)
                try {
                    Mail::to($ticket->user->email)->send(
                        new \App\Mail\TicketReplyNotification($ticket, $reply, $user->name)
                    );
                    Log::info("✓ Email reply notification berhasil dikirim ke: " . $ticket->user->email);
                } catch (\Exception $e) {
                    Log::error('✗ Email reply notification gagal: ' . $e->getMessage());
                }

                // 3. Email STATUS UPDATE (jika status berubah)
                if ($statusChanged) {
                    try {
                        Mail::to($ticket->user->email)->send(new \App\Mail\TicketStatusUpdated($ticket));
                        Log::info("✓ Email status update berhasil dikirim ke: " . $ticket->user->email);
                    } catch (\Exception $e) {
                        Log::error('✗ Email status update gagal: ' . $e->getMessage());
                    }
                }
            }

            return response()->json([
                'message' => 'Balasan terkirim',
                'data' => new TicketResource($ticket)
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Store Reply Error', [
                'error' => $e->getMessage(),
                'code' => $code,
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);
            return response()->json([
                'message' => 'Gagal mengirim balasan',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * NOTIFIKASI TIKET BARU - HANYA UNTUK ADMIN
     * Dikirim ke SEMUA admin + email (DENGAN LAMPIRAN)
     */
    private function notifyAdminsNewTicket($ticket, $user, $attachments = [])
    {
        $admins = User::where('role', 'admin')->get();

        // Buat pesan lengkap dengan info lampiran
        $messageText = $user->name . ' membuat tiket baru #' . $ticket->code . "\n\n";
        $messageText .= "Judul: " . $ticket->title . "\n";
        $messageText .= "Deskripsi: " . $ticket->description . "\n";
        $messageText .= "Prioritas: " . $ticket->priority . "\n";
        
        if (count($attachments) > 0) {
            $messageText .= "\nLampiran (" . count($attachments) . " file):\n";
            foreach ($attachments as $att) {
                $messageText .= "- " . $att['file_name'] . " (" . round($att['file_size'] / 1024, 1) . " KB)\n";
            }
        }

        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'sender_id' => $user->id,
                'type' => 'new_ticket',
                'title' => 'Tiket Baru Dibuat #' . $ticket->code,
                'message' => $messageText,
                'attachments' => $attachments,
                'related_type' => 'App\Models\Ticket',
                'related_id' => $ticket->id,
            ]);
        }

        // Kirim email ke ADMIN EMAIL dari env
        try {
            $adminEmail = config('mail.admin_notification_email');
            
            $email = (new \App\Mail\AdminNotification(
                'Tiket Baru Dibuat - #' . $ticket->code,
                $messageText,
                'new_ticket'
            ))->from(config('mail.from.address'), config('mail.from.name'))
              ->to($adminEmail)
              ->replyTo($user->email, $user->name);
            
            // Attach files ke email
            if (count($attachments) > 0) {
                foreach ($attachments as $attachment) {
                    $filePath = storage_path('app/public/' . $attachment['file_path']);
                    if (file_exists($filePath)) {
                        $email->attach($filePath, [
                            'as' => $attachment['file_name'],
                            'mime' => $attachment['mime_type'],
                        ]);
                    }
                }
            }
            
            Mail::mailer('smtp')->send($email);
                
            Log::info("✓ Email notifikasi tiket baru ke admin berhasil dikirim ke: " . $adminEmail . " dengan " . count($attachments) . " lampiran");
        } catch (\Exception $e) {
            Log::error("✗ Email notifikasi tiket baru ke admin gagal: " . $e->getMessage());
        }
    }

    /**
     * NOTIFIKASI BALASAN TIKET DARI USER - HANYA UNTUK ADMIN YANG MENANGANI TIKET
     * Jika tiket ditangani oleh admin tertentu, notifikasi hanya ke admin itu
     * Jika tidak ada admin yang menangani, notifikasi ke SEMUA admin
     * DENGAN LAMPIRAN
     */
    private function notifyAdminsTicketReply($ticket, $reply, $user, $attachments = [])
    {
        // Cari admin yang pernah membalas tiket ini
        $handlingAdmins = User::where('role', 'admin')
            ->whereIn('id', function($query) use ($ticket) {
                $query->select('user_id')
                    ->from('ticket_replies')
                    ->where('ticket_id', $ticket->id);
            })->get();

        $targetAdmins = [];

        if ($handlingAdmins->count() > 0) {
            $targetAdmins = $handlingAdmins;
        } else {
            $targetAdmins = User::where('role', 'admin')->get();
        }

        // Buat pesan lengkap dengan info lampiran
        $messageText = $user->name . ' membalas tiket #' . $ticket->code . "\n\n";
        $messageText .= "Pesan: " . $reply->content . "\n";
        
        if (count($attachments) > 0) {
            $messageText .= "\nLampiran (" . count($attachments) . " file):\n";
            foreach ($attachments as $att) {
                $messageText .= "- " . $att['file_name'] . " (" . round($att['file_size'] / 1024, 1) . " KB)\n";
            }
        }

        foreach ($targetAdmins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'sender_id' => $user->id,
                'type' => 'ticket_reply',
                'title' => 'Balasan Baru dari User - #' . $ticket->code,
                'message' => $messageText,
                'attachments' => $attachments,
                'related_type' => 'App\Models\Ticket',
                'related_id' => $ticket->id,
            ]);
        }

        // Kirim email ke ADMIN EMAIL dari env
        try {
            $adminEmail = config('mail.admin_notification_email');
            
            $email = (new \App\Mail\AdminNotification(
                'Balasan Baru dari User - #' . $ticket->code,
                $messageText,
                'ticket_reply'
            ))->from(config('mail.from.address'), config('mail.from.name'))
              ->to($adminEmail)
              ->replyTo($user->email, $user->name);
            
            // Attach files ke email
            if (count($attachments) > 0) {
                foreach ($attachments as $attachment) {
                    $filePath = storage_path('app/public/' . $attachment['file_path']);
                    if (file_exists($filePath)) {
                        $email->attach($filePath, [
                            'as' => $attachment['file_name'],
                            'mime' => $attachment['mime_type'],
                        ]);
                    }
                }
            }
            
            Mail::mailer('smtp')->send($email);
                
            Log::info("✓ Email notifikasi balasan ke admin berhasil dikirim ke: " . $adminEmail . " dengan " . count($attachments) . " lampiran");
        } catch (\Exception $e) {
            Log::error("✗ Email notifikasi balasan ke admin gagal: " . $e->getMessage());
        }
    }

    private function getStatusLabel($status)
    {
        $labels = [
            'pending' => 'Pending',
            'on_progress' => 'Sedang Diproses',
            'resolved' => 'Selesai',
            'rejected' => 'Ditolak'
        ];
        return $labels[$status] ?? $status;
    }

    public function getAttachment($id)
    {
        try {
            $attachment = Attachment::findOrFail($id);
            
            $user = Auth::user();
            $ticket = $attachment->reply->ticket;
            
            if ($user->role === 'user' && $ticket->user_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            
            if (!Storage::disk('public')->exists($attachment->file_path)) {
                return response()->json(['message' => 'File not found'], 404);
            }
            
            return response()->file(
                storage_path('app/public/' . $attachment->file_path),
                [
                    'Content-Type' => $attachment->mime_type,
                    'Content-Disposition' => 'inline; filename="' . $attachment->file_name . '"'
                ]
            );
            
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Error retrieving file',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function debugAttachment($id)
    {
        $attachment = Attachment::find($id);
        
        if (!$attachment) {
            return response()->json(['error' => 'Attachment not found in database']);
        }
        
        $fullPath = storage_path('app/public/' . $attachment->file_path);
        $publicPath = public_path('storage/' . $attachment->file_path);
        
        return response()->json([
            'attachment' => $attachment,
            'full_path' => $fullPath,
            'public_path' => $publicPath,
            'file_exists_storage' => file_exists($fullPath),
            'file_exists_public' => file_exists($publicPath),
            'storage_link_exists' => is_link(public_path('storage')),
        ]);
    }
}