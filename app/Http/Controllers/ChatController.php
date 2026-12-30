<?php

namespace App\Http\Controllers;

use App\Models\Conversation;
use App\Models\Message;
use App\Services\ChatBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ChatController extends Controller
{
    public function __construct(private ChatBotService $bot)
    {
    }

    public function index(Request $request): View|RedirectResponse
    {
        if ($this->blockedRole($request)) {
            return redirect()->route($request->user()->homeRouteName());
        }

        $conversation = $this->activeConversation($request);

        return view('public.support', [
            'conversation' => $conversation,
        ]);
    }

    public function send(Request $request): JsonResponse|RedirectResponse
    {
        abort_if($this->blockedRole($request), 403, 'Staff use the staff message inbox.');

        $data = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        $conversation = $this->activeConversation($request);

        if (! $conversation) {
            $user = $request->user();
            if ($user && $user->isCustomer()) {
                $conversation = Conversation::create([
                    'customer_id' => $user->id,
                    'status' => 'bot',
                ]);
            } else {
                $token = Str::random(48);
                $request->session()->put('support_guest_token', $token);
                $conversation = Conversation::create([
                    'guest_token' => $token,
                    'guest_name' => filled($data['guest_name'] ?? null) ? trim($data['guest_name']) : null,
                    'status' => 'bot',
                ]);
            }
        }

        $body = trim($data['body']);
        $isCustomer = $conversation->customer_id !== null;

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => $isCustomer ? 'customer' : 'guest',
            'sender_user_id' => $isCustomer ? $conversation->customer_id : null,
            'body' => $body,
        ]);

        if ($conversation->status === 'bot') {
            $this->bot->respond($conversation, $body);
        }

        $conversation->touch();

        if ($request->expectsJson()) {
            return response()->json($this->payload($conversation->fresh()));
        }

        return redirect()->route('support.show');
    }

    public function messages(Request $request): JsonResponse
    {
        abort_if($this->blockedRole($request), 403);

        return response()->json($this->payload($this->activeConversation($request)));
    }

    private function activeConversation(Request $request): ?Conversation
    {
        $user = $request->user();

        if ($user && $user->isCustomer()) {
            return Conversation::with('customer')
                ->where('customer_id', $user->id)
                ->where('status', '!=', 'closed')
                ->latest('id')
                ->first();
        }

        $token = $request->session()->get('support_guest_token');
        if (! $token) {
            return null;
        }

        return Conversation::with('customer')
            ->where('guest_token', $token)
            ->whereNull('customer_id')
            ->where('status', '!=', 'closed')
            ->latest('id')
            ->first();
    }

    private function blockedRole(Request $request): bool
    {
        return $request->user() !== null && ! $request->user()->isCustomer();
    }

    private function payload(?Conversation $conversation): array
    {
        if (! $conversation) {
            return [
                'status' => 'bot',
                'status_label' => Conversation::STATUS_LABELS['bot'],
                'messages' => [],
            ];
        }

        $conversation->loadMissing(['customer', 'messages.sender']);

        return [
            'status' => $conversation->status,
            'status_label' => $conversation->statusLabel(),
            'messages' => $conversation->messages->map(function (Message $message) use ($conversation) {
                $label = match ($message->sender_type) {
                    'staff' => $message->sender?->name ?? 'Staff',
                    'system' => 'Support assistant',
                    default => $conversation->displayName(),
                };

                return [
                    'id' => $message->id,
                    'sender_type' => $message->sender_type,
                    'sender_label' => $label,
                    'body' => $message->body,
                    'time' => $message->created_at->format('H:i'),
                ];
            })->values()->all(),
        ];
    }
}
