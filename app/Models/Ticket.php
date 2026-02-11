<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id', 
        'title', 
        'description', 
        'priority', 
        'status', 
        'completed_by',
        'completed_at',
        'code'
    ];

    protected $attributes = [
        'status' => 'pending', 
    ];

    protected $casts = [
        'completed_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relasi ke pemilik tiket
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Relasi ke admin yang menyelesaikan
    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    // PENTING: Gunakan nama yang SAMA dengan di controller
    // Di controller Anda pakai 'ticketReplies', jadi pakai ini:
    public function ticketReplies()
    {
        return $this->hasMany(TicketReply::class);
    }

    // Atau bisa juga tambahkan alias untuk fleksibilitas
    public function replies()
    {
        return $this->ticketReplies();
    }
}