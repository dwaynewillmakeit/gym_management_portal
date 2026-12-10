{{-- Change Your Password (Stitch part 10, C108): one centred card, show / hide button per field. --}}
<div class="row justify-content-center">
  <div class="col-md-10 col-lg-8 col-xl-6">
    <form class="card" wire:submit="save">
      <div class="card-header border-bottom d-flex align-items-start gap-3">
        <span class="avatar flex-shrink-0">
          <span class="avatar-initial rounded bg-label-primary"><i class="bx bx-lock-open-alt"></i></span>
        </span>
        <div>
          <h5 class="mb-1">Change Your Password</h5>
          <span class="text-muted">Hi {{ auth()->user()->name }}, enter your current and new password below.</span>
        </div>
      </div>

      <div class="card-body pt-4">
        @foreach([
          ['current_password', 'current-password', 'Current Password', 'Enter current password', 'current-password'],
          ['password', 'password', 'New Password', 'Minimum 8 characters', 'new-password'],
          ['password_confirmation', 'confirm-password', 'Confirm New Password', 'Re-enter new password', 'new-password'],
        ] as [$field, $id, $label, $placeholder, $autocomplete])
          <div class="mb-3" x-data="{ show: false }" wire:key="field-{{ $field }}">
            <label for="{{ $id }}" class="form-label">{{ $label }}</label>
            <div class="input-group input-group-merge">
              <input class="form-control" type="password" :type="show ? 'text' : 'password'" id="{{ $id }}" wire:ignore.self
                     placeholder="{{ $placeholder }}" autocomplete="{{ $autocomplete }}" wire:model="{{ $field }}">
              <button type="button" class="input-group-text" x-on:click="show = ! show" wire:ignore
                      aria-label="Show or hide {{ strtolower($label) }}" :aria-pressed="show">
                <i class="bx" :class="show ? 'bx-show' : 'bx-hide'"></i>
              </button>
            </div>
            @error($field) <span class="text-danger">{{ $message }}</span> @enderror
          </div>
        @endforeach
      </div>

      <div class="card-footer border-top pt-3 d-grid d-sm-flex justify-content-sm-end">
        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
          <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1"></span>
          <i class="bx bx-key me-1" wire:loading.remove wire:target="save"></i>Change Password
        </button>
      </div>
    </form>
  </div>
</div>
