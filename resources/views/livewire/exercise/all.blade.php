@php use App\Enums\ExerciseListType; use App\Models\Exercise; @endphp
<div>
  <div class="card">
    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
      <h5 class="mb-0">Exercise Catalogue</h5>
      <div class="d-flex flex-wrap gap-2">
        @if($canManage)
          <a href="{{ route('exercises.lists') }}" class="btn btn-sm btn-outline-secondary">
            <span class="tf-icons bx bx-list-ul"></span> Categories &amp; equipment
          </a>
          <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal"
                  data-bs-target="#addEditExerciseModal" wire:click="openAddEditModal">
            <span class="tf-icons bx bx-plus"></span> Add Exercise
          </button>
        @endif
      </div>
    </div>
    <div class="card-body">
      <div class="row g-2 mb-3">
        <div class="col-md-4">
          <input type="text" class="form-control" placeholder="Search exercises" aria-label="Search exercises"
                 wire:model.live.debounce.500ms="search">
        </div>
        @foreach([['categoryFilter', ExerciseListType::Category, 'All categories'], ['muscleFilter', ExerciseListType::MuscleGroup, 'All muscle groups'], ['equipmentFilter', ExerciseListType::Equipment, 'All equipment']] as [$prop, $type, $allLabel])
          <div class="col-md-2 col-6">
            <select class="form-select" wire:model.live="{{ $prop }}" aria-label="Filter by {{ strtolower($type->label()) }}">
              <option value="">{{ $allLabel }}</option>
              @foreach($lists[$type->value] ?? [] as $item)
                <option value="{{ $item->id }}">{{ $item->name }}{{ $item->is_active ? '' : ' (inactive)' }}</option>
              @endforeach
            </select>
          </div>
        @endforeach
        <div class="col-md-2 col-6">
          <select class="form-select" wire:model.live="statusFilter" aria-label="Filter by status">
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="all">All</option>
          </select>
        </div>
      </div>
      @if($filtered)
        <div class="mb-3">
          <button type="button" class="btn btn-sm btn-text-secondary p-0" wire:click="clearFilters">Clear filters</button>
        </div>
      @endif

      <div class="table-responsive text-nowrap">
        <table class="table table-hover table-sm">
          <thead>
          <tr>
            <th>Exercise</th>
            <th>Category</th>
            <th>Muscle group</th>
            <th>Equipment</th>
            <th>Records</th>
            <th>Status</th>
            <th>Action Buttons</th>
          </tr>
          </thead>
          <tbody class="table-border-bottom-0">
          @forelse($exercises as $exercise)
            <tr wire:key="exercise-{{ $exercise->id }}">
              <td><a href="{{ route('exercises.show', ['exercise' => $exercise->id]) }}">{{ $exercise->name }}</a></td>
              <td>{{ $exercise->category->name }}</td>
              <td>{{ $exercise->muscleGroup?->name ?? '—' }}</td>
              <td>{{ $exercise->equipment?->name ?? '—' }}</td>
              <td>
                @foreach($exercise->measureLabels() as $label)
                  <span class="badge bg-label-primary">{{ $label }}</span>
                @endforeach
              </td>
              <td>
                @if($exercise->is_active)
                  <span class="badge bg-label-success">Active</span>
                @else
                  <span class="badge bg-label-secondary">Inactive</span>
                @endif
              </td>
              <td>
                <a href="{{ route('exercises.show', ['exercise' => $exercise->id]) }}" class="btn btn-icon btn-sm btn-primary" title="View exercise">
                  <span class="tf-icons bx bx-clipboard"></span>
                </a>
                @if($canManage)
                  <button type="button" class="btn btn-sm btn-warning" data-bs-toggle="modal"
                          data-bs-target="#addEditExerciseModal" wire:click="openAddEditModal({{ $exercise->id }})">
                    Edit
                  </button>
                  @if($exercise->is_active)
                    <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="setActive({{ $exercise->id }}, false)"
                            wire:confirm="Deactivate {{ $exercise->name }}? It stays in the catalogue but can no longer be added to new routines.">
                      Deactivate
                    </button>
                  @else
                    <button type="button" class="btn btn-sm btn-outline-success" wire:click="setActive({{ $exercise->id }}, true)">
                      Activate
                    </button>
                  @endif
                @endif
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" class="text-center text-muted py-4">
                {{ $filtered ? 'No exercises match your filters.' : 'No exercises yet.' }}
              </td>
            </tr>
          @endforelse
          </tbody>
        </table>
      </div>
    </div>
    {{ $exercises->links() }}
  </div>

  @if($canManage)
    {{-- Add / Edit Exercise Modal --}}
    <div class="modal fade" id="addEditExerciseModal" tabindex="-1" style="display: none;" aria-modal="true"
         role="dialog" wire:ignore.self>
      <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">{{ $exerciseId ? 'Edit Exercise' : 'Add Exercise' }}</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <form wire:submit="save">
            <div class="modal-body">
              <div class="row">
                <div class="col-12 mb-3">
                  <label for="exercise-name" class="form-label">Name</label>
                  <input type="text" id="exercise-name" class="form-control" wire:model="form.name" maxlength="150" placeholder="e.g. Barbell back squat">
                  @error('form.name') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
                @foreach([['category_id', ExerciseListType::Category, false], ['muscle_group_id', ExerciseListType::MuscleGroup, true], ['equipment_id', ExerciseListType::Equipment, true]] as [$field, $type, $optional])
                  <div class="col-md-4 mb-3">
                    <label for="exercise-{{ $field }}" class="form-label">{{ $type->label() }}{{ $optional ? ' (optional)' : '' }}</label>
                    <select id="exercise-{{ $field }}" class="form-select" wire:model="form.{{ $field }}">
                      <option value="">{{ $optional ? '—' : 'Choose…' }}</option>
                      @foreach($choices[$type->value] as $item)
                        <option value="{{ $item->id }}">{{ $item->name }}{{ $item->is_active ? '' : ' (inactive)' }}</option>
                      @endforeach
                    </select>
                    @error('form.'.$field) <span class="text-danger">{{ $message }}</span> @enderror
                  </div>
                @endforeach
                <div class="col-12 mb-3">
                  <span class="form-label d-block">What is recorded when this exercise is done</span>
                  @foreach(Exercise::MEASURES as $column => $label)
                    <div class="form-check form-check-inline">
                      <input class="form-check-input" type="checkbox" id="exercise-{{ $column }}" wire:model="form.{{ $column }}">
                      <label class="form-check-label" for="exercise-{{ $column }}">{{ $label }}</label>
                    </div>
                  @endforeach
                  @error('form.measures') <span class="text-danger d-block">{{ $message }}</span> @enderror
                  <small class="text-muted d-block">E.g. bench press: reps and weight; plank: duration; run: distance and duration.</small>
                </div>
                <div class="col-12 mb-2">
                  <label for="exercise-instructions" class="form-label">Instructions (optional)</label>
                  <textarea id="exercise-instructions" class="form-control" rows="4" wire:model="form.instructions"
                            maxlength="{{ App\Livewire\Forms\ExerciseForm::INSTRUCTIONS_MAX }}"
                            placeholder="Setup, technique cues, common mistakes"></textarea>
                  @error('form.instructions') <span class="text-danger">{{ $message }}</span> @enderror
                </div>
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
