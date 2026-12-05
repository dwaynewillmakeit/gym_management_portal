<div>
  {{-- Header card with the administration pills (Stitch part 6). --}}
  <div class="card mb-4">
    <div class="card-body pb-3">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
          <h4 class="mb-1">Roles &amp; Permissions</h4>
          <span class="text-muted">{{ $roles->count() }} {{ $roles->count() === 1 ? 'role' : 'roles' }}<span class="d-none d-sm-inline"> · each user gets the permissions of their roles</span></span>
        </div>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                data-bs-target="#addEditRoleModal" wire:click="openAddEditRoleModal">
          <span class="tf-icons bx bx-plus me-1"></span>Add Role
        </button>
      </div>
      @include('livewire.admin.partials.section-pills', ['active' => 'roles'])
    </div>
  </div>

  <div class="card">
    {{-- Desktop / tablet: table --}}
    <div class="table-responsive text-nowrap d-none d-md-block">
      <table class="table table-hover mb-0">
        <thead>
        <tr>
          <th>Name</th>
          <th class="text-end">Assigned users</th>
          <th>Date created</th>
          <th>Date updated</th>
          <th class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody class="table-border-bottom-0">
        @foreach($roles as $role)
          <tr wire:key="role-{{ $role->id }}">
            <td class="fw-semibold">{{ $role->name }}</td>
            <td class="text-end">{{ $role->users_count }}</td>
            <td>{{ $role->created_at?->format('M d, Y') }}</td>
            <td>{{ $role->updated_at?->format('M d, Y') }}</td>
            <td class="text-end">@include('livewire.role.partials.row-actions')</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>

    {{-- Phones: one row per role --}}
    <ul class="list-group list-group-flush d-md-none">
      @foreach($roles as $role)
        <li class="list-group-item" wire:key="role-card-{{ $role->id }}">
          <div class="d-flex justify-content-between align-items-center gap-2">
            <span>
              <span class="fw-semibold d-block">{{ $role->name }}</span>
              <small class="text-muted text-nowrap">{{ $role->users_count }} {{ $role->users_count === 1 ? 'user' : 'users' }} · {{ $role->updated_at?->format('M d') }}</small>
            </span>
            <span class="d-flex gap-2">@include('livewire.role.partials.row-actions')</span>
          </div>
        </li>
      @endforeach
    </ul>
  </div>

  {{--  Add Edit Role Modal--}}
  <div class="modal fade" id="addEditRoleModal" tabindex="-1" style="display: none;" aria-modal="true"
       role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">{{ $roleId ? 'Rename Role' : 'Add Role' }}</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"
                  aria-label="Close"></button>
        </div>
        <form wire:submit="saveRole">
          <div class="modal-body">

            <div>
              <label for="add-role-name" class="form-label">Name</label>
              <input type="text" class="form-control" id="add-role-name" placeholder="Role Name" wire:model="name">
              @error('name') <span class="text-danger">{{ $message }}</span> @enderror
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
  {{--  Assign Permission Modal--}}
  <div class="modal fade" id="assignPermissionModal" tabindex="-1" style="display: none;" aria-modal="true"
       role="dialog" wire:ignore.self>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Role Permissions</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal"
                  aria-label="Close"></button>
        </div>
        <form wire:submit="assignPermissions">
          <div class="modal-body">

            <div class="row">

              <div class="col-md-12">
                <div class="mb-3">
                  <label for="name" class="form-label">Role:</label>
                  <input type="text" class="form-control" value="{{ $name }}" readonly/>
                </div>
              </div>
            </div>

            <h5 class="mt-4 mb-1">Permissions</h5>
            <small class="text-muted d-block mb-2">Tick what users with this role may do; changes apply when you save.</small>
            <hr class="mt-0">
            <div class="row">
              @foreach($permissions as $permission)
                <div class="col-md-6">
                  <div class="form-check mt-2">
                    <input class="form-check-input" type="checkbox"
                           value="{{$permission->name}}"
                           id="permission-{{ $permission->id }}"
                           wire:model="selectedPermissions">
                    <label class="form-check-label" for="permission-{{ $permission->id }}">
                      {{$permission->name}}
                    </label>
                  </div>
                </div>
              @endforeach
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
  {{--  End Assign Permission Modal--}}
</div>
