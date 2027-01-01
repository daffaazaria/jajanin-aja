<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use App\Notifications\OrderNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');

        $tickets = SupportTicket::query()
            ->with(['user:id,name,email', 'assignedAdmin:id,name'])
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.support.index', [
            'tickets' => $tickets,
            'currentStatus' => $status,
            'openCount' => SupportTicket::query()->whereIn('status', ['open', 'in_progress'])->count(),
        ]);
    }

    public function show(SupportTicket $ticket): View
    {
        $ticket->load(['user:id,name,email', 'replies.user:id,name,role', 'assignedAdmin:id,name']);

        return view('admin.support.show', [
            'ticket' => $ticket,
            'categories' => SupportTicket::categories(),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'status' => ['nullable', 'in:open,in_progress,resolved,closed'],
        ]);

        SupportTicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
            'is_staff' => true,
        ]);

        $updateData = [
            'assigned_to' => $request->user()->id,
        ];

        if (! empty($validated['status'])) {
            $updateData['status'] = $validated['status'];
            if ($validated['status'] === 'resolved') {
                $updateData['resolved_at'] = now();
            }
        } elseif ($ticket->status === 'open') {
            $updateData['status'] = 'in_progress';
        }

        $ticket->update($updateData);

        // Notify the ticket owner that staff has replied.
        $ticket->load('user');
        $ticket->user->notify(new OrderNotification(
            title: __('Tiket dukungan #:id dibalas', ['id' => $ticket->id]),
            message: __('Tim dukungan telah membalas tiket ":subject".', ['subject' => $ticket->subject]),
            url: route('support.show', $ticket),
            type: 'order_status',
        ));

        return redirect()->route('admin.support.show', $ticket)
            ->with('status', __('Balasan terkirim.'));
    }

    public function updateStatus(Request $request, SupportTicket $ticket): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,in_progress,resolved,closed'],
        ]);

        $ticket->update([
            'status' => $validated['status'],
            'resolved_at' => $validated['status'] === 'resolved' ? now() : $ticket->resolved_at,
        ]);

        return back()->with('status', __('Status tiket diperbarui.'));
    }
}
