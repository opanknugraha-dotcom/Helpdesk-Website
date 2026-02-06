<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TicketResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'priority' => $this->priority,
            'user' => [
                'id' => $this->user?->id,
                'name' => $this->user?->name ?? 'Unknown',
            ],
            'completed_by' => $this->completedBy ? [
                'id' => $this->completedBy->id,
                'name' => $this->completedBy->name,
            ] : null,
            
            // FIX: Cek null sebelum collection
            'ticket_replies' => $this->whenLoaded('ticketReplies', function() {
                return $this->ticketReplies ? TicketReplyResource::collection($this->ticketReplies) : [];
            }),
            
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
            'completed_at' => $this->completed_at?->toISOString(),
        ];
    }
}