@extends('layouts.app')

@section('title', 'Chat with ' . $conversation->displayName())

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Chat #{{ $conversation->id }}</span>
        <h1>{{ $conversation->displayName() }}</h1>
        <p class="lead">
            @if ($conversation->customer)
                Customer account · {{ $conversation->customer->email }} · {{ $conversation->customer->phone }}
            @else
                Visitor using the public support page. No account.
            @endif
        </p>
    </div>
    <a class="btn btn-secondary btn-small btn-auto" href="{{ route('staff.messages.index') }}">← All messages</a>
</div>

<div class="split">
    <section class="card" aria-labelledby="conversation-heading">
        <div class="card-header">
            <h2 id="conversation-heading">Conversation</h2>
            <span class="badge {{ $conversation->status === 'waiting' ? 'badge-warn' : ($conversation->status === 'closed' ? 'badge-neutral' : 'badge-info') }}">{{ $conversation->statusLabel() }}</span>
        </div>

        <div class="chat-log" role="log" aria-label="Chat messages" tabindex="0">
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
                    <span class="bubble-meta">{{ $label }} · {{ $message->created_at->format('j M, H:i') }}</span>
                    <p>{{ $message->body }}</p>
                </div>
            @endforeach
        </div>

        @if ($conversation->status === 'closed')
            <div class="flash flash-info mt-2 mb-0"><div>This chat is closed. The customer must start a new chat to send more messages.</div></div>
        @else
            <form class="chat-form" method="POST" action="{{ route('staff.messages.reply', $conversation) }}">
                @csrf
                <div class="field mb-0">
                    <label for="reply-body">Your reply</label>
                    <textarea id="reply-body" name="body" rows="3" maxlength="2000" required placeholder="Write a clear reply. The customer sees it in the chat.">{{ old('body') }}</textarea>
                </div>
                <div class="row">
                    <button type="submit" class="btn btn-primary btn-auto">Send reply</button>
                </div>
            </form>
        @endif
    </section>

    <aside class="stack">
        <div class="card">
            <h2>Chat details</h2>
            <dl class="kv">
                <dt>Status</dt><dd>{{ $conversation->statusLabel() }}</dd>
                <dt>Started</dt><dd>{{ \App\Support\Format::dateTime($conversation->created_at) }}</dd>
                <dt>Assigned to</dt><dd>{{ $conversation->assignedStaff?->name ?? 'Nobody yet' }}</dd>
                <dt>Account</dt><dd>{{ $conversation->customer ? $conversation->customer->email : 'Visitor (guest)' }}</dd>
            </dl>
            @if ($conversation->status !== 'closed')
                <form method="POST" action="{{ route('staff.messages.close', $conversation) }}" class="mt-2">
                    @csrf
                    <button type="submit" class="btn btn-secondary btn-block btn-auto">Close this chat</button>
                </form>
            @endif
        </div>
        <div class="card card-flat">
            <h3>Demo note</h3>
            <p class="small muted mb-0">The assistant is rule-based, not AI. A signed-in customer gets an in-app alert when you reply. Visitors must keep the chat page open to see your reply. No SMS, WhatsApp or email is sent.</p>
        </div>
    </aside>
</div>
@endsection
