<?php

namespace App\Events;

use App\Models\OrderMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public OrderMessage $message,
        public string $orderNumber,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('order.'.$this->orderNumber),
        ];
    }

    public function broadcastAs(): string
    {
        return 'chat.message.sent';
    }

    public function broadcastWith(): array
    {
        $this->message->loadMissing(['sender:id,name', 'replyTo.sender:id,name']);

        return [
            'message' => [
                'id' => $this->message->id,
                'sender_id' => $this->message->sender_id,
                'sender_name' => $this->message->sender->name,
                'body' => $this->message->body,
                'created_at' => $this->message->created_at->format('d M, H:i'),
                'reply_to' => $this->message->replyTo ? [
                    'id' => $this->message->replyTo->id,
                    'sender_name' => $this->message->replyTo->sender->name,
                    'body' => $this->message->replyTo->body,
                ] : null,
                'attachment_url' => $this->message->attachment_path ? asset('storage/'.$this->message->attachment_path) : null,
                'attachment_name' => $this->message->attachment_name,
                'edited_at' => $this->message->edited_at?->format('d M, H:i'),
                'deleted_at' => $this->message->deleted_at?->format('d M, H:i'),
                'read' => false,
            ],
        ];
    }
}
