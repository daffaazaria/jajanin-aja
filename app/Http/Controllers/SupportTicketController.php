<?php

namespace App\Http\Controllers;

use App\Models\SupportTicket;
use App\Models\SupportTicketReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupportTicketController extends Controller
{
    public function index(Request $request): View
    {
        $tickets = SupportTicket::query()
            ->where('user_id', $request->user()->id)
            ->latest()
            ->paginate(15);

        return view('support.index', ['tickets' => $tickets]);
    }

    public function create(): View
    {
        return view('support.create', [
            'categories' => SupportTicket::categories(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'category' => ['required', 'in:order,payment,account,other'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        $ticket = SupportTicket::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return redirect()->route('support.show', $ticket)
            ->with('status', __('Tiket berhasil dikirim. Kami akan segera merespons.'));
    }

    public function show(Request $request, SupportTicket $ticket): View
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);

        $ticket->load(['replies.user:id,name,role']);

        return view('support.show', [
            'ticket' => $ticket,
            'categories' => SupportTicket::categories(),
        ]);
    }

    public function reply(Request $request, SupportTicket $ticket): RedirectResponse
    {
        abort_unless((int) $ticket->user_id === (int) $request->user()->id, 403);
        abort_unless($ticket->isOpen(), 422);

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
        ]);

        SupportTicketReply::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'body' => $validated['body'],
            'is_staff' => false,
        ]);

        return redirect()->route('support.show', $ticket);
    }
}
