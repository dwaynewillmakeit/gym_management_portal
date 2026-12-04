<div class="row justify-content-center">
  {{-- Access is checked in Client\Create (add clients / edit clients). Three-step form (redesign C91). --}}
  @php
    $steps = $this->steps();
    $current = in_array($step, $steps, true) ? $step : $steps[0];
    $position = array_search($current, $steps, true) + 1;
    $meta = [
      1 => ['Contact & Address', 'Required details', 'bx-id-card'],
      2 => ['Measurements', 'Optional baseline', 'bx-ruler'],
      3 => ['Training Goals', 'Diet & focus areas', 'bx-target-lock'],
    ];
    $errorSteps = collect($errors->keys())->map(fn ($k) => \App\Livewire\Forms\ClientForm::stepForError($k))->unique()->all();
    $cancelUrl = $clientId ? route('clients.show', ['client' => $clientId]) : route('clients.all');
  @endphp

  <div class="col-xl-10">
    <div class="card">
      <div class="card-header border-bottom">
        <div class="d-flex justify-content-between align-items-start gap-3 mb-3">
          <div>
            <h5 class="mb-1">{{ $clientId ? 'Edit Client' : 'Add New Client' }}</h5>
            <p class="text-muted small mb-0">
              {{ $clientId ? 'Update contact details and training goals. Measurements are recorded on the profile.' : 'Complete contact info now; measurements and goals can be updated anytime.' }}
            </p>
          </div>
          <a href="{{ $cancelUrl }}" class="btn btn-sm btn-outline-secondary">Cancel</a>
        </div>

        <div class="row g-2" role="tablist" aria-label="Form steps">
          @foreach($steps as $i => $s)
            @php $active = $s === $current; $hasError = in_array($s, $errorSteps, true); @endphp
            {{-- Side by side at every width; phones show the number and title only. --}}
            <div class="col" wire:key="step-tab-{{ $s }}">
              <button type="button" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" wire:click="goToStep({{ $s }})"
                      class="btn w-100 h-100 d-flex flex-column flex-md-row align-items-center text-center text-md-start gap-2 gap-md-3 p-2 p-md-3 border rounded {{ $active ? 'border-primary bg-label-primary' : 'bg-lighter' }}">
                <span class="avatar avatar-sm flex-shrink-0">
                  <span class="avatar-initial rounded {{ $hasError ? 'bg-danger' : ($active ? 'bg-primary' : 'bg-label-secondary') }}">{{ $i + 1 }}</span>
                </span>
                <span>
                  <span class="d-block fw-semibold text-dark small">{{ $meta[$s][0] }}</span>
                  <small class="d-none d-md-block {{ $hasError ? 'text-danger' : 'text-muted' }}">{{ $hasError ? 'Needs attention' : $meta[$s][1] }}</small>
                </span>
              </button>
            </div>
          @endforeach
        </div>
      </div>

      <form wire:submit="save">
        <div class="card-body pt-4">

          {{-- Step 1: contact, emergency contact, address --}}
          @if($current === 1)
            <div class="row g-3">
              <div class="col-md-6">
                <label for="name" class="form-label">Full Name</label>
                <input type="text" class="form-control @error('form.name') is-invalid @enderror" id="name" wire:model.blur="form.name" placeholder="e.g. Shanice Reid">
                @error('form.name') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6">
                <label for="start-date" class="form-label">Start Date</label>
                <input type="date" class="form-control @error('form.start_date') is-invalid @enderror" id="start-date" wire:model.blur="form.start_date">
                @error('form.start_date') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6">
                <label for="telephone" class="form-label">Telephone</label>
                <input type="text" class="form-control @error('form.telephone') is-invalid @enderror" id="telephone" wire:model.blur="form.telephone" placeholder="876-555-0192">
                @error('form.telephone') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6">
                <label for="dob" class="form-label">Date of Birth</label>
                <input type="date" class="form-control @error('form.dob') is-invalid @enderror" id="dob" wire:model.blur="form.dob">
                @error('form.dob') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-12">
                <label for="email" class="form-label">Email (optional)</label>
                <input type="text" class="form-control @error('form.email') is-invalid @enderror" id="email" wire:model.blur="form.email" placeholder="client@example.com">
                @error('form.email') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
            </div>

            <hr class="my-4">
            <h6 class="mb-3">Emergency Contact &amp; Address</h6>
            <div class="row g-3">
              <div class="col-md-6">
                <label for="emergency-contact-name" class="form-label">Emergency Contact Name</label>
                <input type="text" class="form-control @error('form.emergency_contact_name') is-invalid @enderror" id="emergency-contact-name" wire:model.blur="form.emergency_contact_name" placeholder="Full name">
                @error('form.emergency_contact_name') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6">
                <label for="emergency-contact-number" class="form-label">Emergency Contact Number</label>
                <input type="text" class="form-control @error('form.emergency_contact_number') is-invalid @enderror" id="emergency-contact-number" wire:model.blur="form.emergency_contact_number" placeholder="876-555-0144">
                @error('form.emergency_contact_number') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6">
                <label for="street" class="form-label">Street</label>
                <input type="text" class="form-control @error('form.street') is-invalid @enderror" id="street" wire:model.blur="form.street" placeholder="Street address">
                @error('form.street') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6">
                <label for="town" class="form-label">Town</label>
                <input type="text" class="form-control @error('form.town') is-invalid @enderror" id="town" wire:model.blur="form.town" placeholder="Town or city">
                @error('form.town') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
              <div class="col-12">
                <label for="parish" class="form-label">Parish</label>
                <select class="form-select @error('form.parish') is-invalid @enderror" id="parish" wire:model="form.parish">
                  <option value="">Select a parish</option>
                  @foreach($parishes as $parish)
                    <option>{{ $parish }}</option>
                  @endforeach
                </select>
                @error('form.parish') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
            </div>
          @endif

          {{-- Step 2: initial measurements (adding only) --}}
          @if($current === 2)
            <h6 class="mb-1">Initial Measurements (optional)</h6>
            <p class="text-muted small mb-3">Saved as the client's initial assessment, dated the start date. Leave blank anything not measured.</p>
            <div class="row g-3">
              @foreach(\App\Support\Assessments\Metrics::ALL as $key => $metric)
                <div class="col-6 col-md-4" wire:key="initial-{{ $key }}">
                  <label for="initial-{{ $key }}" class="form-label">{{ \App\Support\Assessments\Metrics::labelWithUnit($key) }}</label>
                  <input type="text" inputmode="decimal" class="form-control @error('form.measurements.'.$key) is-invalid @enderror" id="initial-{{ $key }}"
                         wire:model.blur="form.measurements.{{ $key }}"/>
                  @error('form.measurements.'.$key) <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
              @endforeach
            </div>
          @endif

          {{-- Step 3: training goals --}}
          @if($current === 3)
            <div class="row g-4">
              <div class="col-md-6">
                <span class="form-label d-block">Currently on a diet plan?</span>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" id="diet-plan-yes" wire:model.live="form.is_on_diet_plan" value="1">
                  <label class="form-check-label" for="diet-plan-yes">Yes</label>
                </div>
                <div class="form-check form-check-inline">
                  <input class="form-check-input" type="radio" id="diet-plan-no" wire:model.live="form.is_on_diet_plan" value="0">
                  <label class="form-check-label" for="diet-plan-no">No</label>
                </div>
                @error('form.is_on_diet_plan') <span class="text-danger small d-block">{{ $message }}</span> @enderror
              </div>
              <div class="col-md-6">
                <span class="form-label d-block">Body type</span>
                {{-- Stored values unchanged (including the legacy "ecotomorph" spelling). --}}
                @foreach(['endomorph' => 'Endomorph', 'mesomorph' => 'Mesomorph', 'ecotomorph' => 'Ectomorph'] as $value => $label)
                  <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="body-type-{{ $value }}" wire:model="form.body_type" value="{{ $value }}">
                    <label class="form-check-label" for="body-type-{{ $value }}">{{ $label }}</label>
                  </div>
                @endforeach
                @error('form.body_type') <span class="text-danger small d-block">{{ $message }}</span> @enderror
              </div>

              @if($form->is_on_diet_plan === '1')
                <div class="col-12">
                  <label class="form-label" for="diet-plan-description">Describe the diet plan</label>
                  <textarea class="form-control @error('form.diet_plan_description') is-invalid @enderror" id="diet-plan-description" rows="2" wire:model.blur="form.diet_plan_description"></textarea>
                  @error('form.diet_plan_description') <span class="text-danger small">{{ $message }}</span> @enderror
                </div>
              @endif

              <div class="col-12">
                <span class="form-label d-block">Target Areas</span>
                <div class="row g-2">
                  @foreach($majorBodyParts as $bodyPart)
                    <div class="col-6 col-sm-3">
                      <div class="form-check">
                        <input class="form-check-input" type="checkbox" value="{{ $bodyPart }}" id="checkbox-{{ $bodyPart }}" wire:model="form.target_areas"/>
                        <label class="form-check-label" for="checkbox-{{ $bodyPart }}">{{ $bodyPart }}</label>
                      </div>
                    </div>
                  @endforeach
                </div>
                @error('form.target_areas') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>

              <div class="col-12">
                <label class="form-label" for="workout-plan">Workout plan to meet the target</label>
                <textarea class="form-control @error('form.workout_plan') is-invalid @enderror" id="workout-plan" rows="2" wire:model.blur="form.workout_plan" placeholder="Describe the recommended training approach..."></textarea>
                @error('form.workout_plan') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>

              <div class="col-12">
                <label class="form-label" for="ta-person-training">Specific workout program (personal training)</label>
                <textarea class="form-control @error('form.personal_training') is-invalid @enderror" id="ta-person-training" rows="2" wire:model.blur="form.personal_training" placeholder="Optional personal training notes..."></textarea>
                @error('form.personal_training') <span class="text-danger small">{{ $message }}</span> @enderror
              </div>
            </div>
          @endif
        </div>

        <div class="card-footer border-top d-flex justify-content-between align-items-center gap-2 pt-3">
          @if($position > 1)
            <button type="button" class="btn btn-outline-secondary" wire:click="back">
              <i class="bx bx-left-arrow-alt me-1"></i> Back
            </button>
          @else
            <span class="text-muted small">Step {{ $position }} of {{ count($steps) }}</span>
          @endif

          <div class="d-flex align-items-center gap-3">
            @if($position > 1)
              <span class="text-muted small d-none d-sm-inline">Step {{ $position }} of {{ count($steps) }}</span>
            @endif
            @if($position < count($steps))
              @php $nextStep = $steps[$position]; @endphp
              {{-- Editing can save from any step. --}}
              @if($clientId)
                <button type="submit" class="btn btn-outline-primary" wire:loading.attr="disabled" wire:target="save">Save</button>
              @endif
              <button type="button" class="btn btn-primary" wire:click="next" wire:loading.attr="disabled" wire:target="next">
                Next: {{ $meta[$nextStep][0] }} <i class="bx bx-right-arrow-alt ms-1"></i>
              </button>
            @else
              <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span class="spinner-border spinner-border-sm me-1" wire:loading wire:target="save"></span>
                <i class="bx bx-check me-1" wire:loading.remove wire:target="save"></i> Save Client
              </button>
            @endif
          </div>
        </div>
      </form>
    </div>
  </div>
</div>
