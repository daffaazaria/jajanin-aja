<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $request->user()->notifications()->latest()->paginate(20),
        ]);
    }

    public function read(Request $request, DatabaseNotification $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()
            ->whereKey($notification->getKey())
            ->firstOrFail();

        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(Request $request): RedirectResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', __('Semua notifikasi telah ditandai dibaca.'));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $request->user()->unreadNotifications()->count(),
        ]);
    }

    public function preferences(Request $request): View
    {
        return view('notifications.preferences', [
            'preference' => $request->user()->notificationPreference()->firstOrCreate([
                'user_id' => $request->user()->id,
            ]),
        ]);
    }

    public function updatePreferences(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email_enabled' => ['sometimes', 'boolean'],
            'browser_enabled' => ['sometimes', 'boolean'],
            'chat_email' => ['sometimes', 'boolean'],
            'status_email' => ['sometimes', 'boolean'],
            'payment_email' => ['sometimes', 'boolean'],
        ]);
        $request->user()->notificationPreference()->updateOrCreate(
            ['user_id' => $request->user()->id],
            [
                'email_enabled' => $request->boolean('email_enabled'),
                'browser_enabled' => $request->boolean('browser_enabled'),
                'chat_email' => $request->boolean('chat_email'),
                'status_email' => $request->boolean('status_email'),
                'payment_email' => $request->boolean('payment_email'),
            ],
        );

        return back()->with('status', __('Preferensi notifikasi diperbarui.'));
    }
}
