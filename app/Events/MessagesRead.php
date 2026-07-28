<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessagesRead implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $senderId;
    public $readerId;
    public $conversationId;

    /**
     * Dikirim ke channel personal si PENGIRIM pesan (bukan pembaca), isinya
     * "pesan kamu di percakapan ini sudah dibaca sama $readerId", biar centang
     * di layar pengirim otomatis berubah biru tanpa perlu refresh.
     */
    public function __construct($senderId, $readerId, $conversationId)
    {
        $this->senderId = $senderId;
        $this->readerId = $readerId;
        $this->conversationId = $conversationId;
    }

    public function broadcastOn()
    {
        return new PrivateChannel('App.Models.User.'.$this->senderId);
    }

    public function broadcastAs()
    {
        return 'messages.read';
    }

    public function broadcastWith()
    {
        return [
            'reader_id' => $this->readerId,
            'conversation_id' => $this->conversationId,
        ];
    }
}
