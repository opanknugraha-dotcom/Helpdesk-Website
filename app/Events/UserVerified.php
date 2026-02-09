<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast; // Wajib ada ini
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserVerified implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $status;

    /**
     * Create a new event instance.
     * Kita lempar ID user dan status barunya (approved/rejected)
     */
    public function __construct($userId, $status)
    {
        // Data ini yang bakal diterima sama Vue
        $this->userId = $userId;
        $this->status = $status;
    }

    /**
     * Tentukan nama channel-nya. 
     * User bakal dengerin channel spesifik berdasarkan ID mereka.
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('user-registration.' . $this->userId),
        ];
    }

    /**
     * Opsional: Nama event di frontend (defaultnya nama class)
     */
    public function broadcastAs()
    {
        return 'UserVerifiedEvent';
    }
}