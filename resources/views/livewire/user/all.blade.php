<div>
  @can('view user accounts')
    {{-- Header card with the administration pills (Stitch part 6). --}}
    <div class="card mb-4">
      <div class="card-body pb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <h4 class="mb-1">Users</h4>
            <span class="text-muted">
              {{ $counts['total'] }} staff {{ $counts['total'] === 1 ? 'account' : 'accounts' }}<span class="d-none d-sm-inline"> · {{ $counts['active'] }} active, {{ $counts['total'] - $counts['active'] }} disabled</span>
            </span>
          </div>
          @can('add user accounts')
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                    data-bs-target="#addEditUserModal" wire:click="openAddEditUserModal">
              <span class="tf-icons bx bx-user-plus me-1"></span>Add User
            </button>
          @endcan
        </div>
        @include('livewire.admin.partials.section-pills', ['active' => 'users'])
      </div>
    </div>

    <div class="card">
      <div class="card-header border-bottom">
        <div class="row g-2">
          <div class="col-7 col-md-6">
            <div class="input-group input-group-merge">
              <span class="input-group-text"><i class="bx bx-search"></i></span>
              <input type="text" class="form-control" placeholder="Search users" aria-label="Search users"
                     wire:model.live.debounce.500ms="searchName">
            </div>
          </div>
          <div class="col-5 col-md-3">
            <select class="form-select" wire:model.live="statusFilter" aria-label="Filter by status">
              <option value="">Any status</option>
              <option value="active">Active</option>
              <option value="disabled">Disabled</option>
            </select>
          </div>
        </div>
      </div>

      @php
        $roleNames = fn ($user) => $user->roles->pluck('name')->sort()->values();
        $emptyText = $searchName !== '' || $statusFilter !== '' ? 'No users match your filters.' : 'No users yet.';
      @endphp

      {{-- Desktop / tablet: table --}}
      <div class="table-responsive text-nowrap d-none d-md-block">
        <table class="table table-hover mb-0">
          <thead>
          <tr>
            <th>Name</th>
            <th>Email</th>
            <th>Role</th>
            <th>Status</th>
            <th class="text-end">Actions</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($users as $user)
            <tr wire:key="user-{{ $user->id }}">
              <td>
                <span class="d-flex align-items-center gap-2">
                  <span class="avatar avatar-sm flex-shrink-0"><span class="avatar-initial rounded-circle bg-label-primary">{{ \App\Support\Navigation\Breadcrumbs::initials($user->name) }}</span></span>
                  <span class="fw-semibold">{{ $user->name }}</span>
                </span>
              </td>
              <td>{{ $user->email }}</td>
              <td>
                @forelse($roleNames($user) as $role)
                  <span class="badge bg-label-primary">{{ $role }}</span>
                @empty
                  <span class="text-muted">No role</span>
                @endforelse
              </td>
              <td><span class="badge {{ $user->is_active ? 'bg-label-success' : 'bg-label-danger' }}">{{ $user->is_active ? 'Active' : 'Disabled' }}</span></td>
              <td class="text-end">@include('livewire.user.partials.row-actions')</td>
            </tr>
          @empty
            <tr><td colspan="5" class="text-center text-muted py-4">{{ $emptyText }}</td></tr>
          @endforelse
          </tbody>
        </table>
      </div>

      {{-- Phones: one card per user --}}
      <ul class="list-group list-group-flush d-md-none">
        @forelse($users as $user)
          <li class="list-group-item" wire:key="user-card-{{ $user->id }}">
            <div class="d-flex justify-content-between align-items-start gap-2">
              <span class="d-flex align-items-center gap-2" style="min-width: 0;">
                <span class="avatar avatar-sm flex-shrink-0"><span class="avatar-initial rounded-circle bg-label-primary">{{ \App\Support\Navigation\Breadcrumbs::initials($user->name) }}</span></span>
                <span style="min-width: 0;">
                  <span class="fw-semibold d-block">{{ $user->name }}</span>
                  <small class="text-muted d-block text-truncate">{{ $user->email }}</small>
                </span>
              </span>
              <span class="badge {{ $user->is_active ? 'bg-label-success' : 'bg-label-danger' }}">{{ $user->is_active ? 'Active' : 'Disabled' }}</span>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2">
              <small class="text-muted">{{ $roleNames($user)->join(', ') ?: 'No role' }}</small>
              <span class="d-flex gap-2">@include('livewire.user.partials.row-actions')</span>
            </div>
          </li>
        @empty
          <li class="list-group-item text-center text-muted py-4">{{ $emptyText }}</li>
        @endforelse
      </ul>

      {{ $users->links() }}
    </div>

    {{--  Add Edit Modal--}}
    <div class="modal fade" id="addEditUserModal" tabindex="-1" style="display: none;" aria-modal="true"
         role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">
              @if($isEditMode)
                Edit User Account
              @else
                Create User Account
              @endif
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"
                    aria-label="Close"></button>
          </div>
          <form wire:submit="save">
            <div class="modal-body">
              <div class="row  ">
                <div class="col-md-12">
                  <div class="mb-3">
                    <label for="name" class="form-label">Name</label>
                    <input type="text" class="form-control" wire:model="form.name"/>
                    @error('form.name') <span class="text-danger">{{ $message }}</span> @enderror
                  </div>
                </div>
                <div class="col-md-12">
                  <div class="mb-3">
                    <label for="email" class="form-label">Email</label>
                    <input type="email" class="form-control" wire:model="form.email" id="email"/>
                    @error('form.email') <span class="text-danger">{{ $message }}</span> @enderror
                  </div>
                </div>
                @if($isEditMode)
                  <div class="form-check my-3 ms-3">
                    <input class="form-check-input" type="checkbox" value="1" id="change-password-checkbox"
                           wire:model.live="form.isChangingPassword"/>
                    <label class="form-check-label" for="change-password-checkbox">
                      Change Password
                    </label>
                  </div>
                @endif
                @if(!$isEditMode || $form->isChangingPassword)
                  <div class="col-md-12">
                    <div class="mb-3">
                      <label for="password" class="form-label">Password</label>
                      <input class="form-control" type="password" id="password"
                             wire:model="form.password">
                      @error('form.password') <span class="text-danger">{{ $message }}</span> @enderror
                    </div>
                  </div>
                @endif
                @if($isEditMode)
                  <div class="mb-3">
                    <label for="defaultSelect" class="form-label">Status</label>
                    <select id="defaultSelect" class="form-select" wire:model="form.isAccountActive">
                      <option value="active">Active</option>
                      <option value="disable">Disable</option>
                    </select>
                    @error('form.isAccountActive') <span class="text-danger">{{ $message }}</span> @enderror
                  </div>

                @endif

              </div>

            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"
              >Close
              </button>
              <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    {{--  End Add Edit Modal--}}

    {{--  Assign Roles Modal--}}
    <div class="modal fade" id="assignRolesModal" tabindex="-1" style="display: none;" aria-modal="true"
         role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">
              User Roles
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"
                    aria-label="Close"></button>
          </div>
          <form wire:submit="assignRolesToUser">
            <div class="modal-body">
              <div class="row">

                <div class="col-md-12">
                  <div class="mb-3">
                    <label for="name" class="form-label">User:</label>
                    <input type="text" class="form-control" value="{{ $rolesUserName }}" readonly/>
                  </div>
                </div>
              </div>
              <h5 class="mt-5">Roles</h5>
              <hr>

              @foreach($roles as $role)

                <div class="form-check mt-3">
                  <input class="form-check-input" type="checkbox"
                         value="{{$role->name}}"
                         id="role-{{ $role->id }}"
                         wire:model="assignedRoles"
                  >

                  <label class="form-check-label" for="role-{{ $role->id }}">
                    {{$role->name}}
                  </label>
                </div>

              @endforeach
              @error('assignedRoles') <span class="text-danger d-block mt-3">{{ $message }}</span> @enderror

            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal"
              >Close
              </button>
              <button class="btn btn-primary" type="submit">Save changes</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    {{--  End Assign Roles Modal--}}
  @else
    <h4 class="text-center text-secondary">You don't have permission to view user accounts</h4>

  @endcan
</div>
