<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketReplyResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'ticket_id' => $this->ticket_id,
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name ?? 'User',
                'role' => $this->user?->role,       
            ],
            'content' => $this->content,
            'attachments' => $this->whenLoaded('attachments', function () {
                return $this->attachments->map(function ($file) {
                    return [
                        'id' => $file->id,
                        'file_name' => $file->file_name,
                        'file_path' => $file->file_path,
                        'file_type' => $file->file_type,
                        'mime_type' => $file->mime_type,
                        'file_size' => $file->file_size,
                    ];
                });
            }),
            'created_at' => $this->created_at ? $this->created_at->toISOString() : null,
        ];
    }
}