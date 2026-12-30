@extends('layouts.app')

@section('title', 'Customer messages')

@section('content')
<div class="page-head">
    <div>
        <span class="eyebrow">Staff area</span>
        <h1>Messages</h1>
        <p class="lead">Customers who ask for a person appear here. Reply in the chat. Signed-in customers also get an in-app alert.</p>
    </div>
</div>

@forelse ($conversations as $conversation)
    @php $last = $conversation->messages->last(); @endphp
    <a class="msg-item {{ $conversation->status === 'waiting' ? 'unread' : '' }}" href="{{ route('staff.messages.show', $conversation) }}">
        <div class="row row-between">
            <strong>{{ $conversation->displayName() }} @if ($conversation->customer) <span class="small muted">(customer)</span> @else <span class="small muted">(visitor)</span> @endif</strong>
            <span class="badge {{ $conversation->status === 'waiting' ? 'badge-warn' : ($conversation->status === 'closed' ? 'badge-neutral' : 'badge-info') }}">{{ $conversation->statusLabel() }}</span>
        </div>
        <div class="msg-preview">{{ $last ? ($last->sender_type === 'staff' ? 'Staff: ' : '') . \Illuminate\Support\Str::limit($last->body, 130) : 'No messages yet.' }}</div>
        <div class="small muted mt-1">Updated {{ \App\Support\Format::dateTime($conversation->updated_at) }}@if ($conversation->assignedStaff) · {{ $conversation->assignedStaff->name }}@endif</div>
    </a>
@empty
    <div class="card"><p class="muted mb-0">No chats yet. Use the support chat on the public site to start one.</p></div>
@endforelse

{{ $conversations->links('partials.pagination') }}
@endsection
