<div>
  {{-- Header card with the administration pills (Stitch part 6). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <h4 class="mb-1">Settings</h4>
      <span class="text-muted">Gym details and payment methods used across the app.</span>
      @include('livewire.admin.partials.section-pills', ['active' => 'settings'])
    </div>
  </div>

  <div class="row">
    <div class="col-lg-6 mb-4">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-0">Gym details</h5>
          <small class="text-muted">Printed on receipts and progress reports and shown in client emails.</small>
        </div>
        <div class="card-body">
          <form wire:submit="saveDetails">
            <div class="mb-3">
              <label for="gym-name" class="form-label">Gym name</label>
              <input type="text" id="gym-name" class="form-control" wire:model="name" maxlength="150">
              @error('name') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
            <div class="mb-3">
              <label for="gym-address" class="form-label">Address (optional)</label>
              <input type="text" id="gym-address" class="form-control" wire:model="address" maxlength="255">
              @error('address') <span class="text-danger">{{ $message }}</span> @enderror
            </div>
            <div class="row">
              <div class="col-md-6 mb-3">
                <label for="gym-phone" class="form-label">Phone (optional)</label>
                <input type="text" id="gym-phone" class="form-control" wire:model="phone" maxlength="50">
                @error('phone') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6 mb-3">
                <label for="gym-email" class="form-label">Email (optional)</label>
                <input type="email" id="gym-email" class="form-control" wire:model="email" maxlength="150">
                @error('email') <span class="text-danger">{{ $message }}</span> @enderror
              </div>
            </div>
            <div class="text-end">
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveDetails">
                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="saveDetails"></span>
                Save gym details
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-6 mb-4">
      <div class="card h-100">
        <div class="card-header">
          <h5 class="mb-0">Payment methods</h5>
          <small class="text-muted">Active methods are offered for new payments, refunds, income and expenses. Inactive ones still show on old records.</small>
        </div>
        <div class="card-body">
          <form wire:submit="saveMethods">
            @error('methods') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
            <ul class="list-unstyled mb-3">
              @foreach($methods as $i => $method)
                <li class="d-flex align-items-start gap-2 mb-2" wire:key="method-{{ $i }}">
                  <div class="flex-grow-1">
                    <input type="text" class="form-control" wire:model="methods.{{ $i }}.label" maxlength="{{ App\Support\Settings\GymSettings::LABEL_MAX }}"
                           aria-label="Method name {{ $i + 1 }}" placeholder="e.g. Mobile money">
                    @error("methods.$i.label") <span class="text-danger">{{ $message }}</span> @enderror
                  </div>
                  <div class="form-check form-switch mt-2">
                    <input class="form-check-input" type="checkbox" id="method-active-{{ $i }}" wire:model="methods.{{ $i }}.active">
                    <label class="form-check-label" for="method-active-{{ $i }}">Active</label>
                  </div>
                  @if($i >= $savedCount)
                    <button type="button" class="btn btn-sm btn-outline-danger mt-1" wire:click="removeMethod({{ $i }})" aria-label="Remove new method">
                      <span class="bx bx-x"></span>
                    </button>
                  @endif
                </li>
              @endforeach
            </ul>
            <div class="d-flex justify-content-between">
              <button type="button" class="btn btn-outline-secondary" wire:click="addMethod">
                <span class="tf-icons bx bx-plus"></span> Add method
              </button>
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveMethods">
                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="saveMethods"></span>
                Save payment methods
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
