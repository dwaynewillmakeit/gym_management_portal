<?php

namespace App\Livewire\Communication;

use App\Actions\Communication\SendClientMessage;
use App\Models\Client;
use App\Models\ClientMessage;
use App\Models\Membership;
use App\Support\Communication\Templates;
use App\Support\Communication\WhatsApp;
use App\Support\Documents\ProgressPdf;
use App\Support\Documents\ReceiptPdf;
use App\Support\Progress\Period;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * A button plus modal to contact a client (MVP 14): free-text message,
 * expiry reminder, receipt or progress report, by email (PDF attached
 * where relevant) or, for messages and reminders, a WhatsApp link.
 * Embedded on the client profile, membership page and progress page.
 */
class Compose extends Component
{
  use AuthorizesRequests;

  #[Locked]
  public int $clientId;

  #[Locked]
  public ?int $membershipId = null;

  #[Locked]
  public string $type = 'message';

  #[Locked]
  public string $range = '';

  /** Button text and style, set by the embedding page. */
  #[Locked]
  public string $label = '';

  #[Locked]
  public string $buttonClass = 'btn btn-sm btn-outline-primary';

  public string $subject = '';

  public string $body = '';

  /** WhatsApp link prepared by openWhatsapp(), shown as a fallback when the pop-up is blocked. */
  public ?string $whatsappUrl = null;

  public function mount(Client $client, string $type = 'message', ?Membership $membership = null, string $range = '', string $label = '', ?string $buttonClass = null): void
  {
    abort_unless(array_key_exists($type, ClientMessage::TYPES), 404);
    $membership = $membership?->exists ? $membership : null; // Livewire may inject an empty model when none is passed
    abort_if($membership && $membership->client_id !== $client->id, 404); // the membership must belong to the client
    $this->clientId = $client->id;
    $this->membershipId = $membership?->id;
    $this->type = $type;
    $this->range = $type === 'progress' ? Period::normalise($range) : '';
    $this->label = $label ?: ($type === 'message' ? 'Message' : 'Email ' . strtolower(ClientMessage::TYPES[$type]));
    $this->buttonClass = $buttonClass ?? $this->buttonClass;
    $this->authorizeSend();
    [$this->subject, $this->body] = Templates::for($type, $client, $membership, $this->range);
  }

  public function render()
  {
    $client = $this->client();

    return view('livewire.communication.compose', [
      'client' => $client,
      'modalId' => 'compose-' . $this->type . '-' . $this->clientId . '-' . ($this->membershipId ?? 0),
      'typeLabel' => ClientMessage::TYPES[$this->type],
      'canWhatsapp' => in_array($this->type, ClientMessage::WHATSAPP_TYPES, true) && WhatsApp::number($client->telephone) !== null,
      'attachment' => match ($this->type) {
        'receipt' => ReceiptPdf::filename($this->membership()),
        'progress' => ProgressPdf::filename($client, $this->range),
        default => null,
      },
    ]);
  }

  /** Back to the template text (e.g. after cancelling a draft). */
  public function resetDraft(): void
  {
    $this->authorizeSend();
    [$this->subject, $this->body] = Templates::for($this->type, $this->client(), $this->membership(), $this->range);
    $this->whatsappUrl = null;
    $this->resetValidation();
  }

  public function sendEmail(SendClientMessage $send)
  {
    $this->authorizeSend();
    $this->validate($this->rules(true), [], ['body' => 'message']);
    $client = $this->client();
    $membership = $this->membership();

    $pdf = match ($this->type) {
      'receipt' => ['name' => ReceiptPdf::filename($membership), 'content' => ReceiptPdf::make($membership)->output()],
      'progress' => ['name' => ProgressPdf::filename($client, $this->range), 'content' => ProgressPdf::make($client, $this->range, auth()->user())->output()],
      default => null,
    };

    $message = $send->email($client, $this->type, trim($this->subject), trim($this->body), $membership, $pdf);

    if ($message->status === ClientMessage::STATUS_SENT) {
      session()->flash('success', ClientMessage::TYPES[$this->type] . ' emailed to ' . $message->recipient . '.');
    } else {
      session()->flash('error', 'The email to ' . $message->recipient . ' could not be sent. It was logged as failed; check the mail settings and try again.');
    }

    return $this->redirect($this->returnUrl());
  }

  public function openWhatsapp(SendClientMessage $send): void
  {
    $this->authorizeSend();
    $this->validate($this->rules(false), [], ['body' => 'message']);

    $this->whatsappUrl = $send->whatsapp($this->client(), $this->type, trim($this->body), $this->membership());
    $this->js('window.open(' . json_encode($this->whatsappUrl) . ', "_blank")');
    $this->dispatch('client-message-logged');
  }

  private function rules(bool $email): array
  {
    return [
      'subject' => $email ? ['required', 'string', 'max:' . ClientMessage::SUBJECT_MAX] : ['nullable', 'string', 'max:' . ClientMessage::SUBJECT_MAX],
      'body' => ['required', 'string', 'max:' . ClientMessage::BODY_MAX],
    ];
  }

  private function authorizeSend(): void
  {
    $this->authorize('send', [ClientMessage::class, $this->client(), $this->type, $this->membership()]);
    // Data rules that hold even for admins (Gate::before passes every policy).
    $m = $this->membership();
    if ($this->type === 'reminder') {
      abort_unless($m && $m->status()->value === 'active', 403);
    }
    if ($this->type === 'receipt') {
      abort_unless($m && $m->hasReceipt(), 403);
    }
  }

  private function returnUrl(): string
  {
    return match ($this->type) {
      'receipt', 'reminder' => route('memberships.show', ['membership' => $this->membershipId]),
      'progress' => route('clients.progress', ['client' => $this->clientId, 'range' => $this->range]),
      default => route('clients.show', ['client' => $this->clientId]),
    };
  }

  private function client(): Client
  {
    return Client::findOrFail($this->clientId);
  }

  private function membership(): ?Membership
  {
    return $this->membershipId ? Membership::where('client_id', $this->clientId)->findOrFail($this->membershipId) : null;
  }
}
