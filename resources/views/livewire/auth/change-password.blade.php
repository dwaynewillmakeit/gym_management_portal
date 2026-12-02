<div>
  <div class="card">
    <div class="card-body">
      <h5 class="mb-5">Hi {{auth()->user()->name}}, enter your current and new password below:</h5>

      <form wire:submit.prevent="save">
        <div class="mb-3 row">
          <label for="current-password" class="col-md-2 col-form-label">Current Password</label>
          <div class="col-md-5">
            <input class="form-control" type="password" id="current-password" autocomplete="current-password"
                   wire:model.defer="current_password">
            @error('current_password') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
        </div>
        <div class="mb-3 row">
          <label for="password" class="col-md-2 col-form-label">New Password</label>
          <div class="col-md-5">
            <input class="form-control" type="password" id="password" autocomplete="new-password"
                   wire:model.defer="password">
            @error('password') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
        </div>
        <div class="mb-3 row">
          <label for="confirm-password" class="col-md-2 col-form-label">Confirm New Password</label>
          <div class="col-md-5">
            <input class="form-control" type="password" id="confirm-password" autocomplete="new-password"
                   wire:model.defer="password_confirmation">
            @error('password_confirmation') <span class="text-danger">{{ $message }}</span> @enderror
          </div>
        </div>

        <button class="btn btn-primary">Change Password</button>
      </form>
    </div>
  </div>
</div>
