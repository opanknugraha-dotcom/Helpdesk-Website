<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\TicketReplyStoreRequest;
use App\Http\Requests\TicketStoreRequest;
use App\Http\Resources\TicketReplyResource;
use App\Models\Attachment;
use Illuminate\Support\Facades\Mail;
use App\Mail\TicketStatusUpdated;
use App\Mail\TicketReplyNotification;
use Illuminate\Support\Facades\Storage;
use App\Http\Resources\TicketResource;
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
            /** @var User $user */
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
        /** @var User $user */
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

            // Notify admin (HANYA SEKALI DAN HANYA JIKA USER YANG BUAT)
            if ($user->role === 'user') {
                $this->notifyAdmins(
                    'Tiket Baru Dibuat',
                    $user->name . ' membuat tiket baru #' . $ticket->code,
                    'new_ticket',
                    'App\Models\Ticket',
                    $ticket->id
                );
            }

            // Jika ada attachment, buat reply pertama
            if ($request->hasFile('attachments')) {

                $reply = TicketReply::create([
                    'ticket_id' => $ticket->id,
                    'user_id' => $user->id,
                    'content' => '',
                ]);

                foreach ($request->file('attachments') as $file) {
                    $filePath = $file->store('attachments', 'public');

                    $reply->attachments()->create([
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'file_type' => $file->getClientOriginalExtension(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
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

            // KIRIM EMAIL KE USER
            if ($ticket->user && $ticket->user->email) {
                try {
                    Mail::to($ticket->user->email)->send(new TicketStatusUpdated($ticket));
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

            if ($request->hasFile('attachments')) {
                foreach ($request->file('attachments') as $file) {
                    $filePath = $file->store('attachments', 'public');
                    $reply->attachments()->create([
                        'file_name' => $file->getClientOriginalName(),
                        'file_path' => $filePath,
                        'file_type' => $file->getClientOriginalExtension(),
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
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
                // 1. Notifikasi ke Admin (Website + Email)
                $this->notifyAdmins(
                    'Balasan Baru dari User',
                    $user->name . ' membalas tiket #' . $ticket->code,
                    'ticket_reply',
                    'App\Models\Ticket',
                    $ticket->id
                );

                // 2. Email ke Admin
                try {
                    Mail::to(env('ADMIN_NOTIFICATION_EMAIL'))
                        ->send(new TicketReplyNotification($ticket, $reply, $user->name));
                    Log::info("✓ Email reply ke admin berhasil dikirim");
                } catch (\Exception $e) {
                    Log::error("✗ Email reply ke admin gagal: " . $e->getMessage());
                }
            }
            
            // JIKA ADMIN YANG REPLY
            if ($user->role === 'admin' && $ticket->user && $ticket->user->email) {
                // 1. Email notifikasi REPLY ke User (TANPA membuat notifikasi di database untuk admin)
                try {
                    Mail::to($ticket->user->email)->send(
                        new TicketReplyNotification($ticket, $reply, $user->name)
                    );
                    Log::info("✓ Email reply notification berhasil dikirim ke: " . $ticket->user->email);
                } catch (\Exception $e) {
                    Log::error('✗ Email reply notification gagal: ' . $e->getMessage());
                }

                // 2. Email STATUS UPDATE (jika status berubah)
                if ($statusChanged) {
                    try {
                        Mail::to($ticket->user->email)->send(new TicketStatusUpdated($ticket));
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

    public function getAttachment($id)
    {
        try {
            $attachment = Attachment::findOrFail($id);
            
            // Cek apakah user punya akses ke ticket ini
            $user = Auth::user();
            $ticket = $attachment->reply->ticket;
            
            if ($user->role === 'user' && $ticket->user_id !== $user->id) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            
            // Cek apakah file ada
            if (!Storage::disk('public')->exists($attachment->file_path)) {
                return response()->json(['message' => 'File not found'], 404);
            }
            
            // Return file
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

    /**
     * PENTING: Fungsi ini HANYA mengirim notifikasi jika sender adalah USER
     * Admin tidak akan membuat notifikasi untuk admin lain
     */
    private function notifyAdmins($title, $message, $type, $relatedType = null, $relatedId = null)
    {
        $sender = Auth::user();
        
        // HANYA KIRIM NOTIFIKASI JIKA SENDER ADALAH USER (BUKAN ADMIN)
        if ($sender->role !== 'user') {
            return; // Skip notifikasi jika sender adalah admin
        }

        $admins = User::where('role', 'admin')->get();

        foreach ($admins as $admin) {
            Notification::create([
                'user_id' => $admin->id,
                'sender_id' => $sender->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'related_type' => $relatedType,
                'related_id' => $relatedId,
            ]);
        }

        // KIRIM EMAIL KE ADMIN
        try {
            Mail::to(env('ADMIN_NOTIFICATION_EMAIL'))
                ->send(new \App\Mail\AdminNotification($title, $message, $type));
            Log::info("✓ Email notifikasi ke admin berhasil dikirim");
        } catch (\Exception $e) {
            Log::error("✗ Email notifikasi ke admin gagal: " . $e->getMessage());
        }
    }
}