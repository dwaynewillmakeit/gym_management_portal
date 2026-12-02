<div>
  <div class="card">
    <h5 class="card-header">Trainers</h5>
    <div class="card-body">
      <div class="row g-2 mb-3">
        <div class="col-md-6">
          <input type="text" class="form-control" placeholder="Search by name or email" aria-label="Search trainers"
                 wire:model.live.debounce.500ms="search">
        </div>
        <div class="col-md-3">
          <select class="form-select" wire:model.live="statusFilter" aria-label="Filter by status">
            <option value="active">Active trainers</option>
            <option value="inactive">Inactive trainers</option>
            <option value="">All trainers</option>
          </select>
        </div>
        <div class="col-md-3 text-md-end">
          @if($canManage)
            <button type="button" class="btn btn-secondary" data-bs-toggle="modal"
                    data-bs-target="#addEditTrainerModal" wire:click="openAddEditModal">
              <span class="tf-icons bx bx-plus"></span> Add Trainer
            </button>
          @endif
        </div>
      </div>

      <div class="table-responsive text-nowrap">
        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Name</th>
            <th>Phone</th>
            <th>Specialties</th>
            <th>Current clients</th>
            <th>Status</th>
            <th>Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($trainers as $trainer)
            <tr wire:key="trainer-{{ $trainer->id }}">
              <td>
                <a href="{{ route('trainers.show', ['trainer' => $trainer->id]) }}">{{ $trainer->user->name }}</a>
                <small class="text-muted d-block">{{ $trainer->user->email }}</small>
              </td>
              <td>{{ $trainer->phone ?: '—' }}</td>
              <td class="text-wrap">{{ $trainer->specialties ?: '—' }}</td>
              <td>{{ $trainer->current_assignments_count }}</td>
              <td>
                @if($trainer->is_active)
                  <span class="badge bg-label-success">Active</span>
                @else
                  <span class="badge bg-label-secondary">Inactive</span>
                @endif
                @unless($trainer->user->is_active)
                  <span class="badge bg-label-warning" title="This staff account is disabled on the Users page">Login disabled</span>
                @endunless
              </td>
              <td>
                <a href="{{ route('trainers.show', ['trainer' => $trainer->id]) }}" class="btn btn-icon btn-sm btn-primary" title="View trainer">
                  <span class="tf-icons bx bx-clipboard"></span>
                </a>
                @if($canManage)
                  <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                          data-bs-target="#addEditTrainerModal" wire:click="openAddEditModal({{ $trainer->id }})">
                    Edit
                  </button>
                  @if($trainer->is_active)
                    <button type="button" class="btn btn-sm btn-outline-secondary"
                            wire:click="deactivate({{ $trainer->id }})"
                            wire:confirm="Deactivate {{ $trainer->user->name }}? {{ $trainer->current_assignments_count ? 'Their '.$trainer->current_assignments_count.' current client assignment(s) will be ended today. ' : '' }}They are also removed from the training groups they lead. Their login is not changed.">
                      Deactivate
                    </button>
                  @else
                    <button type="button" class="btn btn-sm btn-outline-success" wire:click="reactivate({{ $trainer->id }})">
                      Reactivate
                    </button>
                  @endif
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="6" class="text-center text-muted py-4">
                {{ $search !== '' || $statusFilter !== 'active' ? 'No trainers match your filters.' : 'No active trainers yet.' }}
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $trainers->links() }}
  </div>

  @if($canManage)
    {{--  Add / Edit Trainer Modal--}}
    <div class="modal fade" id="addEditTrainerModal" tabindex="-1" style="display: none;" aria-modal="true"
         role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ $trainerId ? 'Edit Trainer: '.$editingName : 'Add Trainer' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="save">
            <div class="modal-body">
              <div class="row">
                @unless($trainerId)
                  <div class="col-12 mb-3">
                    <label for="trainer-user" class="form-label">Staff account</label>
                    <select id="trainer-user" class="form-select" wire:model="form.user_id">
                      <option value="">Choose a staff member…</option>
                      @foreach($availableUsers as $u)
                        <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->email }})</option>
                      @endforeach
                    </select>
                    @error('form.user_id') <span class="text-danger">{{ $message }}</span> @enderror
                    <small class="text-muted d-block mt-1">
                      Only active staff who aren't trainers yet are listed.
                      @can('add user accounts')
                        New to the gym? <a href="{{ route('users.all') }}">Create their staff account</a> first.
                      @else
                        New staff need a staff account first (Users page).
                      @endcan
                    </small>
                  </div>
                @endunless
                <div class="col-md-6 mb-3">
                  <label for="trainer-phone" class="form-label">Phone (optional)</label>
                  <input type="text" id="trainer-phone" class="form-control" wire:model="form.phone" maxlength="30" placeholder="876-555-0123">
                  @error('form.phone') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-md-6 mb-3">
                  <label for="trainer-started" class="form-label">Started on (optional)</label>
                  <input type="date" id="trainer-started" class="form-control" wire:model="form.started_on">
                  @error('form.started_on') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-12 mb-3">
                  <label for="trainer-specialties" class="form-label">Specialties (optional)</label>
                  <input type="text" id="trainer-specialties" class="form-control" wire:model="form.specialties" maxlength="255"
                         placeholder="e.g. Weight loss, strength training">
                  @error('form.specialties') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                <div class="col-12 mb-2">
                  <label for="trainer-bio" class="form-label">Bio (optional)</label>
                  <textarea id="trainer-bio" class="form-control" rows="3" wire:model="form.bio"
                            maxlength="{{ App\Livewire\Forms\TrainerProfileForm::BIO_MAX }}"></textarea>
                  @error('form.bio') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                @unless($trainerId)
                  <div class="col-12">
                    <div class="alert alert-info mb-0">
                      The staff member gets the Trainer role, which lets them see the clients assigned to them.
                    </div>
                  </div>
                @endunless
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading wire:target="save" class="spinner-border spinner-border-sm me-1"></span>
                Save
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  @endif
</div>
