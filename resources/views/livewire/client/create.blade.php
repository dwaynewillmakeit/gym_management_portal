<div class="row">
  {{-- Access is checked in Client\Create (add clients / edit clients). --}}
    <div class="col-lg-12 mb-4 order-0">
      <div class="card">
        <div class="d-flex align-items-end row">
          <div class="col-sm-12">
            <div class="card-body">

              <form id="" class="mb-3" wire:submit="save">
                @csrf
                <div class="row">
                  <div class="col">
                    <div class="mb-3">
                      <label for="name" class="form-label">Name</label>
                      <input type="text" class="form-control" id="name" name="name" wire:model.blur="form.name"
                             placeholder="Name">
                      @error('form.name') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col">
                    <div class="mb-3">
                      <label for="start-date" class="form-label">Start Date</label>
                      <input type="date" class="form-control" id="start-date" name="start_date"
                             wire:model.blur="form.start_date">
                      @error('form.start_date') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col">
                    <div class="mb-3">
                      <label for="telephone" class="form-label">Telephone</label>
                      <input type="text" class="form-control" id="telephone" name="telephone"
                             wire:model.blur="form.telephone" placeholder="Telephone">
                      @error('form.telephone') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col">
                    <div class="mb-3">
                      <label for="dob" class="form-label">Date of Birth</label>
                      <input type="date" class="form-control" id="dob" wire:model.blur="form.dob">
                      @error('form.dob') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                </div>
                <div class="row">
                  <div class="col">
                    <div class="mb-3">
                      <label for="email" class="form-label">Email</label>
                      <input type="text" class="form-control" id="email" name="email"
                             wire:model.blur="form.email" placeholder="Email">
                      @error('form.email') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>

                </div>

                <div class="row">
                  <div class="col">
                    <div class="mb-3">
                      <label for="emergency-contact-number" class="form-label">Emergency Contact Number</label>
                      <input type="text" class="form-control" id="emergency-contact-number"
                             placeholder="Emergency Contact Number" wire:model.blur="form.emergency_contact_number">
                      @error('form.emergency_contact_number') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col">
                    <div class="mb-3">
                      <label for="emergency-contact-name" class="form-label">Emergency Contact Name</label>
                      <input type="text" class="form-control" id="emergency-contact-name"
                             placeholder="Emergency Contact Name" wire:model.blur="form.emergency_contact_name"/>
                      @error('form.emergency_contact_name') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col">
                    <div class="mb-3">
                      <label for="street" class="form-label">Street</label>
                      <input type="text" class="form-control" id="street" placeholder="Street"
                             wire:model.blur="form.street">
                      @error('form.street') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col">
                    <div class="mb-3">
                      <label for="town" class="form-label">Town</label>
                      <input type="text" class="form-control" id="town" placeholder="Town" wire:model.blur="form.town"/>
                      @error('form.town') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col">
                    <div class="mb-3">
                      <label for="parish" class="form-label">Parish</label>
                      <select type="text" class="form-control" id="parish" wire:model="form.parish">
                        <option value="">Select a parish</option>
                        @foreach($parishes as $parish )
                          <option>{{$parish}}</option>
                        @endforeach
                      </select>
                      @error('form.parish') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col">
                    <p class="form-label mt-2 mb-3">Is Client currently on a diet plan? </p>

                    <div class="mb-3 form-check form-check-inline">

                      <input type="radio" id="diet-plan-yes" wire:model.live="form.is_on_diet_plan" value="1">
                      <label for="diet-plan-yes" class="form-label">Yes</label>

                    </div>

                    <div class="mb-3 form-check form-check-inline">
                      <input type="radio" id="diet-plan-no" wire:model.live="form.is_on_diet_plan" value="0">
                      <label for="diet-plan-no" class="form-label">No</label>
                    </div>

                    @if($form->is_on_diet_plan === '1')
                      <div class="mb-4">
                        <label class="form-label" for="diet-plan-description">Describe diet plan</label>
                        <textarea class="form-control " id="diet-plan-description"
                                  wire:model.blur="form.diet_plan_description"></textarea>
                        @error('form.diet_plan_description') <span class="error">{{ $message }}</span> @enderror
                      </div>
                    @endif

                  </div>
                </div>

                <p class="form-label">Initial Measurements: </p>
                <div class="row">
                  <div class="col-md-4">
                    <div class="mb-3">
                      <label for="bmi" class="form-label">BMI</label>
                      <input type="text" class="form-control" id="bmi" placeholder="BMI" wire:model.blur="form.bmi"/>
                      @error('form.bmi') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="mb-3">
                      <label for="bone" class="form-label">Bone</label>
                      <input type="text" class="form-control" id="bone" placeholder="Bone" wire:model.blur="form.bone"/>
                      @error('form.bone') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="mb-3">
                      <label for="muscle" class="form-label">Muscle</label>
                      <input type="text" class="form-control" id="muscle" placeholder="Muscle"
                             wire:model.blur="form.muscle"/>
                      @error('form.muscle') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="mb-3">
                      <label for="fat" class="form-label">Fat</label>
                      <input type="text" class="form-control" id="fat" placeholder="Fat" wire:model.blur="form.fat"/>
                      @error('form.fat') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                  <div class="col-md-4">
                    <div class="mb-3">
                      <label for="water" class="form-label">Water</label>
                      <input type="text" class="form-control" id="water" placeholder="Water" wire:model.blur="form.water"/>
                      @error('form.water') <span class="error">{{ $message }}</span> @enderror
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col">
                    <p class="form-label">Body type: </p>

                    <div class="mb-3 form-check form-check-inline">

                      <input type="radio" id="body-type-endomorph" wire:model="form.body_type" value="endomorph">
                      <label for="body-type-endomorph" class="form-label">Endomorph</label>

                    </div>

                    <div class="mb-3 form-check form-check-inline">
                      <input type="radio" id="body-type-mesomorph" wire:model="form.body_type" value="mesomorph">
                      <label for="body-type-mesomorph" class="form-label">Mesomorph</label>
                    </div>

                    <div class="mb-3 form-check form-check-inline">
                      <input type="radio" id="body-type-ectomorph" wire:model="form.body_type" value="ecotomorph">
                      <label for="body-type-ectomorph" class="form-label">Ectomorph</label>
                    </div>


                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label" for="workout-plan">
                    What type of workout plan should be implemented to help client meet there target?
                  </label>
                  <textarea class="form-control " id="workout-plan" wire:model.blur="form.workout_plan"></textarea>
                  @error('form.workout_plan') <span class="error">{{ $message }}</span> @enderror
                </div>

                <div>
                  <p class="form-label">
                    Target Areas:
                  </p>
                  <div class="row mb-5">
                    @foreach($majorBodyParts as $bodyPart)
                      <div class="col-sm-4 col-md-3">

                        <div class="form-check ">
                          <input class="form-check-input" type="checkbox" value="{{$bodyPart}}"
                                 id="{{"checkbox-".$bodyPart}}" wire:model="form.target_areas"/>
                          <label class="form-check-label" for="{{"checkbox-".$bodyPart}}">
                            {{$bodyPart}}
                          </label>

                        </div>
                      </div>
                    @endforeach
                    @error('form.target_areas') <span class="error">{{ $message }}</span> @enderror

                  </div>
                </div>

                <div class="mb-3">
                  <label class="form-label" for="ta-person-training">
                    Specific Workout Program (Personal Training)
                  </label>
                  <textarea class="form-control " id="ta-person-training"
                            wire:model.blur="form.personal_training"></textarea>
                  @error('form.personal_training') <span class="error">{{ $message }}</span> @enderror
                </div>


                <button class="btn btn-primary d-grid w-100 mt-5">
                  Submit
                </button>

                @if($errors->any())
                  <p class="text-danger text-center font-bold mt-3">Failed to save Client Information. Please address
                    all errors and resubmit</p>

                @endif
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
</div>

