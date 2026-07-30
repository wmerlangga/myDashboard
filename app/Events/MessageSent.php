<?php

namespace App\Events;

use App\Models\Message;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;
    public $recipientId;

    public function __construct(Message $message, $recipientId)
    {
        $this->message = $message;
        $this->recipientId = $recipientId;
    }

    /**
     * Broadcast lewat channel PERSONAL milik si penerima pesan
     * (bukan channel per-percakapan), jadi cukup 1x subscribe
     * per user buat nerima semua pesan masuk dari siapapun.
     */
    public function broadcastOn()
    {
        return new PrivateChannel('App.Models.User.'.$this->recipientId);
    }

    public function broadcastAs()
    {
        return 'message.sent';
    }

    public function broadcastWith()
    {
        return [
            'id' => $this->message->id,
            'conversation_id' => $this->message->conversation_id,
            'sender_id' => $this->message->sender_id,
            'sender_name' => $this->message->sender->name,
            'body' => $this->message->body,
            'created_at' => $this->message->created_at->format('H:i'),
            'attachment_url' => $this->message->attachmentUrl(),
            'attachment_name' => $this->message->attachment_name,
            'attachment_mime' => $this->message->attachment_mime,
            'attachment_size_formatted' => $this->message->attachmentSizeFormatted(),
            'is_image' => $this->message->isImageAttachment(),
            'reply_to' => $this->message->replyTo ? [
                'id' => $this->message->replyTo->id,
                'sender_name' => $this->message->replyTo->sender->name,
                'body' => $this->message->replyTo->body,
                'is_attachment_only' => empty($this->message->replyTo->body) && $this->message->replyTo->hasAttachment(),
                'attachment_name' => $this->message->replyTo->attachment_name,
            ] : null,
        ];
    }
}