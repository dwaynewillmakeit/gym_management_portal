<span>
  <button type="button" class="{{ $buttonClass }}" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}" wire:click="resetDraft">
    <span class="tf-icons bx {{ $type === 'message' ? 'bx-message-square-dots' : ($type === 'reminder' ? 'bx-bell' : 'bx-envelope') }}"></span> {{ $label }}
  </button>

  <div class="modal fade text-start" id="{{ $modalId }}" tabindex="-1" aria-hidden="true" wire:ignore.self>
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <form class="modal-content" wire:submit="sendEmail">
        <div class="modal-header">
          <h5 class="modal-title">{{ $typeLabel }} to {{ $client->name }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-2 mb-3 small">
            <div class="col-sm-6">
              <span class="text-muted">Email:</span>
              @if($client->email) {{ $client->email }} @else <span class="text-warning">none on file</span> @endif
            </div>
            <div class="col-sm-6">
              <span class="text-muted">Phone:</span> {{ $client->telephone ?: '–' }}
            </div>
          </div>

          <div class="mb-3">
            <label for="{{ $modalId }}-subject" class="form-label">Subject (email)</label>
            <input type="text" id="{{ $modalId }}-subject" class="form-control" wire:model="subject" maxlength="{{ \App\Models\ClientMessage::SUBJECT_MAX }}">
            @error('subject') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
          <div class="mb-2">
            <label for="{{ $modalId }}-body" class="form-label">Message</label>
            <textarea id="{{ $modalId }}-body" class="form-control" rows="8" wire:model="body" maxlength="{{ \App\Models\ClientMessage::BODY_MAX }}"></textarea>
            @error('body') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
          @if($attachment)
            <p class="small mb-0"><span class="tf-icons bx bx-paperclip"></span> {{ $attachment }} will be attached to the email.</p>
          @endif

          @if($whatsappUrl)
            <div class="alert alert-info py-2 mt-3 mb-0">
              WhatsApp should have opened in a new tab. If it didn't,
              <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="alert-link">open WhatsApp</a>.
              Press send in WhatsApp to deliver the message.
            </div>
          @endif
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
          @if($canWhatsapp)
            <button type="button" class="btn btn-outline-success" wire:click="openWhatsapp" wire:loading.attr="disabled">
              <span class="tf-icons bx bxl-whatsapp"></span> WhatsApp
            </button>
          @endif
          <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" @disabled(! $client->email)>
            <span wire:loading wire:target="sendEmail" class="spinner-border spinner-border-sm me-1" role="status"></span>
            <span class="tf-icons bx bx-send"></span> Send email
          </button>
        </div>
      </form>
    </div>
  </div>
</span>
