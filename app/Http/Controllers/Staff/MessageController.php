<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Conversation;
use App\Models\Message;
use App\Services\AlertService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class MessageController extends Controller
{
    public function __construct(private AlertService $alerts)
    {
    }

    public function index(): View
    {
        $conversations = Conversation::with(['customer', 'assignedStaff', 'messages'])
            ->orderByRaw("CASE status WHEN 'waiting' THEN 0 WHEN 'assigned' THEN 1 WHEN 'bot' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at')
            ->paginate(15);

        return view('staff.messages.index', ['conversations' => $conversations]);
    }

    public function show(Conversation $conversation): View
    {
        $conversation->load(['customer', 'assignedStaff', 'messages.sender']);

        $conversation->messages()
            ->whereIn('sender_type', ['customer', 'guest'])
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        return view('staff.messages.show', ['conversation' => $conversation]);
    }

    public function reply(Request $request, Conversation $conversation): RedirectResponse
    {
        $data = $request->validate(['body' => ['required', 'string', 'max:2000']]);

        $conversation->refresh();

        if ($conversation->status === 'closed') {
            return back()->with('error', 'This chat is closed. The customer must start a new chat.');
        }

        $message = DB::transaction(function () use ($request, $conversation, $data) {
            $locked = Conversation::whereKey($conversation->id)->lockForUpdate()->firstOrFail();

            $message = Message::create([
                'conversation_id' => $locked->id,
                'sender_type' => 'staff',
                'sender_user_id' => $request->user()->id,
                'body' => trim($data['body']),
            ]);

            $locked->update([
                'assigned_staff_id' => $request->user()->id,
                'status' => 'assigned',
                'subject' => $locked->subject ?: \Illuminate\Support\Str::limit(trim($data['body']), 60),
            ]);

            return $message;
        });

        $conversation = $conversation->fresh(['customer']);
        if ($conversation->customer) {
            $this->alerts->supportReply($conversation->customer, $message->body);
        }

        AuditLog::record('support.staff_reply', 'conversation', $conversation->id, ['message_id' => $message->id]);

        return back()->with('success', 'Reply sent. The customer can see it in the chat' . ($conversation->customer ? ' and an in-app alert was recorded.' : '.'));
    }

    public function close(Conversation $conversation): RedirectResponse
    {
        if ($conversation->status === 'closed') {
            return back();
        }

        $conversation->update(['status' => 'closed']);
        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'body' => 'This chat was closed by staff. Start a new chat if you need more help.',
        ]);

        AuditLog::record('support.closed', 'conversation', $conversation->id);

        return back()->with('success', 'Chat closed.');
    }
}
