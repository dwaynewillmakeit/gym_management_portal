<?php

namespace App\Actions\Communication;

use App\Mail\ClientMessageMail;
use App\Models\Client;
use App\Models\ClientMessage;
use App\Models\Membership;
use App\Support\Communication\WhatsApp;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Sends an email to a client or records a WhatsApp link opening, and logs
 * it (MVP 14, R53). Callers authorize (ClientMessagePolicy::send) and
 * validate the subject / text shape first.
 */
class SendClientMessage
{
    /**
     * @param array{name: string, content: string}|null $pdf
     */
    public function email(Client $client, string $type, string $subject, string $body, ?Membership $membership = null, ?array $pdf = null): ClientMessage
    {
        if (! filled($client->email)) {
            throw ValidationException::withMessages(['subject' => 'This client has no email address. Add one on the client record first.']);
        }

        $message = $this->record($client, $type, ClientMessage::CHANNEL_EMAIL, $client->email, $subject, $body, $membership, $pdf['name'] ?? null);
        try {
            Mail::to($client->email, $client->name)->send(new ClientMessageMail($subject, $body, $pdf));
            $message->forceFill(['status' => ClientMessage::STATUS_SENT, 'error' => null])->save();
        } catch (Throwable $e) {
            Log::warning('Client email failed', ['client_message_id' => $message->id, 'error' => $e->getMessage()]);
            $message->forceFill(['status' => ClientMessage::STATUS_FAILED, 'error' => mb_substr($e->getMessage(), 0, 255)])->save();
        }

        return $message;
    }

    /** Logs a WhatsApp link opening and returns the link. */
    public function whatsapp(Client $client, string $type, string $body, ?Membership $membership = null): string
    {
        $number = WhatsApp::number($client->telephone);
        if ($number === null || ! in_array($type, ClientMessage::WHATSAPP_TYPES, true)) {
            throw ValidationException::withMessages(['body' => 'This client\'s phone number can\'t be used for WhatsApp.']);
        }

        $this->record($client, $type, ClientMessage::CHANNEL_WHATSAPP, '+' . $number, null, $body, $membership, null, ClientMessage::STATUS_OPENED);

        return WhatsApp::link($number, $body);
    }

    private function record(Client $client, string $type, string $channel, string $recipient, ?string $subject, string $body, ?Membership $membership, ?string $attachment, string $status = ClientMessage::STATUS_FAILED): ClientMessage
    {
        $message = new ClientMessage();
        $message->forceFill([
            'client_id' => $client->id,
            'membership_id' => $membership?->id,
            'type' => $type,
            'channel' => $channel,
            'recipient' => $recipient,
            'subject' => $subject,
            'body' => $body,
            'attachment' => $attachment,
            // Saved before sending so a send that dies half-way still leaves a trace.
            'status' => $status,
            'error' => $status === ClientMessage::STATUS_FAILED ? 'Not sent yet' : null,
        ])->save();

        return $message;
    }
}
