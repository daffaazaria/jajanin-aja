<?php

namespace App\Http\Controllers;

use App\Events\ChatMessageSent;
use App\Models\Order;
use App\Models\OrderChatRead;
use App\Models\OrderChatTyping;
use App\Models\OrderMessage;
use App\Notifications\OrderNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderChatController extends Controller
{
    public function show(Request $request, Order $order): View
    {
        $order = $this->orderForParticipant($request, $order);
        $order->load(['restaurant', 'messages.sender', 'messages.replyTo.sender']);
        $this->markRead($request, $order);

        return view('orders.chat', [
            'order' => $order,
        ]);
    }

    public function store(Request $request, Order $order): RedirectResponse
    {
        $order = $this->orderForParticipant($request, $order);
        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'required_without:body'],
            'reply_to_message_id' => ['nullable', 'integer', 'exists:order_messages,id'],
        ]);
        $throttleKey = 'chat:'.$request->user()->id.'|'.$order->id;
        if (RateLimiter::tooManyAttempts($throttleKey, 30)) {
            throw ValidationException::withMessages([
                'body' => __('Terlalu banyak pesan. Coba lagi dalam :seconds detik.', [
                    'seconds' => RateLimiter::availableIn($throttleKey),
                ]),
            ]);
        }
        RateLimiter::hit($throttleKey, 60);

        if (! empty($validated['reply_to_message_id'])) {
            $reply = OrderMessage::query()
                ->whereKey($validated['reply_to_message_id'])
                ->where('order_id', $order->id)
                ->first();
            abort_unless($reply, 404);
        }

        $message = $order->messages()->create([
            'sender_id' => $request->user()->id,
            'body' => ! empty($validated['body']) ? trim($validated['body']) : null,
            'reply_to_message_id' => $validated['reply_to_message_id'] ?? null,
            'attachment_path' => $request->hasFile('attachment')
                ? $request->file('attachment')->store('chat-attachments', 'public')
                : null,
            'attachment_name' => $request->hasFile('attachment') ? $request->file('attachment')->getClientOriginalName() : null,
            'attachment_mime' => $request->hasFile('attachment') ? $request->file('attachment')->getMimeType() : null,
            'attachment_size' => $request->hasFile('attachment') ? $request->file('attachment')->getSize() : null,
        ]);
        $message->load(['sender:id,name', 'replyTo.sender:id,name']);
        broadcast(new ChatMessageSent($message, $order->order_number));

        $order->loadMissing(['user', 'restaurant.owner']);
        $recipient = (int) $request->user()->id === (int) $order->user_id
            ? $order->restaurant->owner
            : $order->user;
        $recipient->notify(new OrderNotification(
            (string) __('Pesan baru dari :name', ['name' => $request->user()->name]),
            $message->body ?? __('Mengirim gambar'),
            route('orders.chat', $order->order_number),
            'chat',
        ));

        return to_route('orders.chat', $order->order_number)
            ->with('status', __('Pesan terkirim.'));
    }

    public function messages(Request $request, Order $order): JsonResponse
    {
        $order = $this->orderForParticipant($request, $order);
        $validated = $request->validate([
            'after' => ['sometimes', 'integer', 'min:0'],
        ]);

        $messages = $order->messages()
            ->with(['sender:id,name', 'replyTo.sender:id,name'])
            ->where('id', '>', $validated['after'] ?? 0)
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(function (OrderMessage $message) use ($request, $order): array {
                return [
                    'id' => $message->id,
                    'sender_id' => $message->sender_id,
                    'sender_name' => $message->sender->name,
                    'body' => $message->body,
                    'created_at' => $message->created_at->format('d M, H:i'),
                    'reply_to' => $message->replyTo ? [
                        'id' => $message->replyTo->id,
                        'sender_name' => $message->replyTo->sender->name,
                        'body' => $message->replyTo->body,
                    ] : null,
                    'attachment_url' => $message->attachment_path ? Storage::url($message->attachment_path) : null,
                    'attachment_name' => $message->attachment_name,
                    'edited_at' => $message->edited_at?->format('d M, H:i'),
                    'deleted_at' => $message->deleted_at?->format('d M, H:i'),
                    'read' => $this->isReadByOtherParticipant($request, $order, $message),
                ];
            });

        $this->markRead($request, $order, $messages->max('id') ?? 0);

        return response()->json([
            'messages' => $messages,
        ]);
    }

    public function update(Request $request, Order $order, OrderMessage $message): RedirectResponse
    {
        $order = $this->orderForParticipant($request, $order);
        abort_unless((int) $message->order_id === (int) $order->id
            && (int) $message->sender_id === (int) $request->user()->id
            && ! $message->deleted_at, 404);
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);
        $message->update([
            'body' => trim($validated['body']),
            'edited_at' => now(),
        ]);

        return back()->with('status', __('Pesan diperbarui.'));
    }

    public function destroy(Request $request, Order $order, OrderMessage $message): RedirectResponse
    {
        $order = $this->orderForParticipant($request, $order);
        abort_unless((int) $message->order_id === (int) $order->id
            && (int) $message->sender_id === (int) $request->user()->id
            && ! $message->deleted_at, 404);
        $message->update([
            'body' => null,
            'attachment_path' => null,
            'deleted_at' => now(),
        ]);

        return back()->with('status', __('Pesan dihapus.'));
    }

    public function typing(Request $request, Order $order): JsonResponse
    {
        $order = $this->orderForParticipant($request, $order);
        $validated = $request->validate([
            'typing' => ['required', 'boolean'],
        ]);
        if ($request->boolean('typing')) {
            OrderChatTyping::query()->updateOrCreate(
                ['order_id' => $order->id, 'user_id' => $request->user()->id],
                ['updated_at' => now()],
            );
        } else {
            OrderChatTyping::query()
                ->where('order_id', $order->id)
                ->where('user_id', $request->user()->id)
                ->delete();
        }

        return response()->json(['ok' => true]);
    }

    public function typingStatus(Request $request, Order $order): JsonResponse
    {
        $order = $this->orderForParticipant($request, $order);
        $typing = $order->chatTypings()
            ->with('user:id,name')
            ->where('user_id', '!=', $request->user()->id)
            ->where('updated_at', '>', now()->subSeconds(8))
            ->first();

        return response()->json([
            'typing' => (bool) $typing,
            'name' => $typing?->user->name,
        ]);
    }

    private function orderForParticipant(Request $request, Order $order): Order
    {
        $user = $request->user();
        $isBuyer = (int) $order->user_id === (int) $user->id;
        $isRestaurantOwner = (int) $order->restaurant()->value('owner_id') === (int) $user->id;

        abort_unless($isBuyer || $isRestaurantOwner, 404);

        return $order;
    }

    private function markRead(Request $request, Order $order, ?int $lastMessageId = null): void
    {
        $lastMessageId ??= (int) $order->messages()->max('id');

        OrderChatRead::query()->updateOrCreate(
            [
                'order_id' => $order->id,
                'user_id' => $request->user()->id,
            ],
            [
                'last_read_message_id' => $lastMessageId,
            ],
        );
    }

    private function isReadByOtherParticipant(Request $request, Order $order, OrderMessage $message): bool
    {
        if ((int) $message->sender_id !== (int) $request->user()->id) {
            return false;
        }
        $otherUserId = (int) $request->user()->id === (int) $order->user_id
            ? (int) $order->restaurant()->value('owner_id')
            : (int) $order->user_id;
        $lastRead = (int) OrderChatRead::query()
            ->where('order_id', $order->id)
            ->where('user_id', $otherUserId)
            ->value('last_read_message_id');

        return $lastRead >= (int) $message->id;
    }
}
