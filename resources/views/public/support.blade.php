@extends('layouts.app')

@section('title', 'Support chat')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Support</span>
        <h1>Support chat</h1>
        <p class="lead">Ask the assistant about a tracking number. Type <strong>person</strong> at any time to ask a staff member for help.</p>
    </div>
</div>

<div class="split">
    <section class="card" aria-labelledby="chat-heading">
        <div class="card-header">
            <h2 id="chat-heading">Chat</h2>
            <span class="badge badge-neutral" data-chat-status>Chat status: {{ $conversation ? $conversation->statusLabel() : 'Support assistant' }}</span>
        </div>

        <div data-chat-shell data-messages-url="{{ route('support.messages') }}">
            <div class="chat-log" data-chat-log role="log" aria-live="polite" aria-label="Chat messages" tabindex="0">
                @if ($conversation && $conversation->messages->isNotEmpty())
                    @foreach ($conversation->messages as $message)
                        @php
                            $kind = in_array($message->sender_type, ['customer', 'guest'], true) ? 'customer' : ($message->sender_type === 'staff' ? 'staff' : 'system');
                            $label = match ($message->sender_type) {
                                'staff' => $message->sender?->name ?? 'Staff',
                                'system' => 'Support assistant',
                                default => $conversation->displayName(),
                            };
                        @endphp
                        <div class="bubble bubble-{{ $kind }}">
                            <span class="bubble-meta">{{ $label }} · {{ $message->created_at->format('H:i') }}</span>
                            <p>{{ $message->body }}</p>
                        </div>
                    @endforeach
                @else
                    <p class="chat-empty">Send a message to start. You can ask about a tracking number like HB-100001.</p>
                @endif
            </div>

            <div class="chat-connection" data-chat-connection role="status"></div>

            <form class="chat-form" data-chat-form method="POST" action="{{ route('support.message') }}">
                @csrf
                @guest
                    <div class="field mb-0">
                        <label for="guest_name">Your name <span class="optional">(optional)</span></label>
                        <input id="guest_name" name="guest_name" type="text" maxlength="80" value="{{ old('guest_name', $conversation?->guest_name) }}" autocomplete="name">
                    </div>
                @endguest
                <div class="field mb-0">
                    <label for="chat-body" class="sr-only">Your message</label>
                    <div class="chat-form-row">
                        <textarea id="chat-body" name="body" rows="2" maxlength="1000" placeholder="Type your message. Include a tracking number like HB-100001." required>{{ old('body') }}</textarea>
                        <button type="submit" class="btn btn-primary btn-auto">Send</button>
                    </div>
                </div>
            </form>
        </div>
    </section>

    <aside class="stack">
        <div class="card">
            <h2>What this chat can do</h2>
            <ul class="stack-sm" style="padding-left:1.1rem;">
                <li>Look up a tracking number and give the latest status.</li>
                <li>Tell you about a delay on that parcel.</li>
                <li>Hand over to a staff member when you type <strong>person</strong>.</li>
                <li>Keep the conversation here in the demo. Replies show on this page.</li>
            </ul>
        </div>
        <div class="card card-flat">
            <h3>What is simulated</h3>
            <p class="small muted mb-1">This is a simple rule-based assistant, not AI. It does not send SMS, WhatsApp or email. A staff member can reply from the demo staff inbox.</p>
            <p class="small muted mb-0">Try: <span class="mono">HB-100005</span>, then type <span class="mono">person</span>.</p>
        </div>
        @guest
            <div class="card card-flat">
                <p class="small mb-0">Signed-in customers see replies in the same chat and get an in-app alert. <a href="{{ route('login') }}">Sign in</a></p>
            </div>
        @endguest
    </aside>
</div>
@endsection
