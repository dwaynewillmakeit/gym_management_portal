@php use App\Enums\ExerciseListType; use App\Models\Exercise; @endphp
<div>
  {{-- Exercise catalogue (Stitch part 5): header with count, search with icon, cards on phones. --}}
  <div class="card">
    <div class="card-header border-bottom">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
          <h5 class="mb-1">Exercise Catalogue</h5>
          <p class="text-muted small mb-0">
            {{ $exercises->total() }} {{ $exercises->total() === 1 ? 'exercise' : 'exercises' }} · {{ ['active' => 'Active library', 'inactive' => 'Inactive exercises', 'all' => 'Whole library'][$statusFilter] ?? 'Active library' }}{{ $filtered && $statusFilter === 'active' ? ', filtered' : '' }}
          </p>
        </div>
        @if($canManage)
          <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('exercises.lists') }}" class="btn btn-sm btn-outline-secondary d-none d-sm-inline-block">
              <span class="tf-icons bx bx-slider-alt me-1"></span>Categories &amp; equipment
            </a>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal"
                    data-bs-target="#addEditExerciseModal" wire:click="openAddEditModal">
              <span class="tf-icons bx bx-plus"></span> Add Exercise
            </button>
          </div>
        @endif
      </div>
      <div class="row g-2">
        <div class="col-md-4">
          <div class="input-group input-group-merge">
            <span class="input-group-text"><i class="bx bx-search"></i></span>
            <input type="text" class="form-control" placeholder="Search exercises" aria-label="Search exercises"
                   wire:model.live.debounce.500ms="search">
          </div>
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
        <div class="mt-2">
          <button type="button" class="btn btn-sm btn-text-secondary p-0" wire:click="clearFilters">Clear filters</button>
        </div>
      @endif
    </div>

    @php $emptyText = $filtered ? 'No exercises match your filters.' : 'No exercises yet.'; @endphp

    {{-- Desktop / tablet: table --}}
    <div class="table-responsive text-nowrap d-none d-md-block">
      <table class="table table-hover mb-0">
        <thead>
        <tr>
          <th>Exercise</th>
          <th>Category</th>
          <th>Muscle group</th>
          <th>Equipment</th>
          <th>Records</th>
          <th>Status</th>
          <th class="text-end">Actions</th>
        </tr>
        </thead>
        <tbody class="table-border-bottom-0">
        @forelse($exercises as $exercise)
          <tr wire:key="exercise-{{ $exercise->id }}">
            <td><a href="{{ route('exercises.show', ['exercise' => $exercise->id]) }}" class="fw-semibold">{{ $exercise->name }}</a></td>
            <td><span class="badge bg-label-primary">{{ $exercise->category->name }}</span></td>
            <td>{{ $exercise->muscleGroup?->name ?? '—' }}</td>
            <td>{{ $exercise->equipment?->name ?? '—' }}</td>
            <td>
              @foreach($exercise->measureLabels() as $label)
                <span class="badge bg-label-secondary">{{ $label }}</span>
              @endforeach
            </td>
            <td>
              <span class="badge {{ $exercise->is_active ? 'bg-label-success' : 'bg-label-secondary' }}">{{ $exercise->is_active ? 'Active' : 'Inactive' }}</span>
            </td>
            <td class="text-end">
              @include('livewire.exercise.partials.row-actions')
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="7" class="text-center text-muted py-4">{{ $emptyText }}</td>
          </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    {{-- Phones: one card per exercise --}}
    <ul class="list-group list-group-flush d-md-none">
      @forelse($exercises as $exercise)
        <li class="list-group-item" wire:key="exercise-card-{{ $exercise->id }}">
          <div class="d-flex justify-content-between align-items-start gap-2">
            <div>
              <a href="{{ route('exercises.show', ['exercise' => $exercise->id]) }}" class="fw-semibold">{{ $exercise->name }}</a>
              <small class="text-muted d-block">
                {{ collect([$exercise->category->name, $exercise->muscleGroup?->name, $exercise->equipment?->name])->filter()->join(' · ') }}
              </small>
            </div>
            @unless($exercise->is_active)
              <span class="badge bg-label-secondary">Inactive</span>
            @endunless
          </div>
          <div class="d-flex flex-wrap gap-1 my-2">
            @foreach($exercise->measureLabels() as $label)
              <span class="badge bg-label-secondary">{{ $label }}</span>
            @endforeach
          </div>
          @if($canManage)
            <div class="d-flex flex-wrap gap-2">
              @include('livewire.exercise.partials.row-actions')
            </div>
          @endif
        </li>
      @empty
        <li class="list-group-item text-center text-muted py-4">{{ $emptyText }}</li>
      @endforelse
    </ul>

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
