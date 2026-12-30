<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Parcel;
use Illuminate\Support\Str;

class ChatBotService
{
    public function respond(Conversation $conversation, string $body): ?Message
    {
        if ($conversation->status !== 'bot') {
            return null;
        }

        $lower = Str::lower($body);

        if ($this->asksForPerson($lower)) {
            return $this->handOff($conversation, 'You asked for a person. A staff member will reply here.');
        }

        if (preg_match('/\bHB-\d{6}\b/i', $body, $matches)) {
            $tracking = strtoupper($matches[0]);
            $parcel = Parcel::with(['route', 'events' => function ($query) {
                $query->where('is_public', true)->orderByDesc('occurred_at')->orderByDesc('id');
            }])->where('tracking_number', $tracking)->first();

            if (! $parcel) {
                return $this->systemMessage(
                    $conversation,
                    "I could not find {$tracking}. Check the number and try again. You can also type \"person\" to speak to a staff member.",
                );
            }

            $reply = "{$parcel->tracking_number}: ".$parcel->statusLabelText().'.';
            if ($parcel->parent) {
                $reply .= " This parcel is packed inside combined parcel {$parcel->parent->tracking_number}. Track that number for delivery updates.";
            }
            if ($parcel->is_delayed) {
                $reply .= ' Delayed: '.($parcel->delay_reason ?: 'reason not given yet').'.';
            }
            $last = $parcel->events->first();
            if ($last) {
                $reply .= ' Last update: '.$last->occurred_at->format('j M Y, H:i').' — '.($last->note ?: $last->statusLabel());
            }
            $reply .= "\n\nType \"person\" if you want a staff member to help you further.";

            return $this->systemMessage($conversation, $reply);
        }

        if (preg_match('/\b(track|tracking|where|status|parcel|package|delivery|delay|late|arrive)\b/i', $lower)) {
            return $this->systemMessage(
                $conversation,
                'Send me a tracking number that looks like HB-100001 and I will tell you the latest status. Type "person" to speak to a staff member.',
            );
        }

        return $this->systemMessage(
            $conversation,
            'Hello. I can answer tracking questions in this demo. Send your tracking number (for example HB-100001). For anything else, type "person" to ask a staff member.',
        );
    }

    public function handOff(Conversation $conversation, string $message = 'A staff member will reply here as soon as possible.'): Message
    {
        $conversation->update(['status' => 'waiting']);

        return $this->systemMessage($conversation, $message.' This demo does not send messages outside this chat page.');
    }

    private function asksForPerson(string $lower): bool
    {
        return (bool) preg_match('/\b(human|agent|person|staff|someone|representative|operator|talk to)\b/i', $lower);
    }

    private function systemMessage(Conversation $conversation, string $body): Message
    {
        return Message::create([
            'conversation_id' => $conversation->id,
            'sender_type' => 'system',
            'body' => $body,
        ]);
    }
}
