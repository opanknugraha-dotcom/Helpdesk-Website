<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attachment extends Model
{
    protected $fillable = [
        'ticket_reply_id',
        'file_name',
        'file_path',
        'file_type',
        'mime_type',
        'file_size'
    ];

    public function ticketReply()
    {
        return $this->belongsTo(TicketReply::class);
    }
}
