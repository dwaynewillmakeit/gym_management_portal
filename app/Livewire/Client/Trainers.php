<?php

namespace App\Livewire\Client;

use App\Actions\Trainers\AssignTrainer;
use App\Models\Client;
use App\Models\ClientTrainerAssignment;
use App\Models\TrainerProfile;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Trainers card on the client profile (decisions C33, R28). Visible to anyone
 * who can open the profile; assigning and ending need `assign trainers`.
 * Assignments are always loaded through $this->client.
 */
class Trainers extends Component
{
  use AuthorizesRequests;

  public Client $client;

  public string $assignTrainerId = '';

  public string $assignStartedOn = '';

  /** The assignment being ended inline, or null. */
  #[Locked]
  public ?int $endingId = null;

  public string $endOn = '';

  public string $endReason = '';

  public function mount(Client $client): void
  {
    $this->client = $client;
    $this->assignStartedOn = BusinessDate::today()->format('Y-m-d');
  }

  public function render()
  {
    $assignments = $this->client->trainerAssignments()
      ->with(['trainer.user:id,name', 'ender:id,name'])
      ->orderByRaw('ended_on is not null')
      ->orderByDesc('started_on')->orderByDesc('id')
      ->get();
    $current = $assignments->filter->isCurrent();

    $canAssign = auth()->user()->can('create', ClientTrainerAssignment::class);

    return view('livewire.client.trainers', [
      'current' => $current,
      'past' => $assignments->reject->isCurrent(),
      'canAssign' => $canAssign,
      'canViewTrainers' => auth()->user()->can('viewAny', TrainerProfile::class),
      'trainerOptions' => $canAssign && $this->client->isActive()
        ? TrainerProfile::assignable()
          ->whereNotIn('id', $current->pluck('trainer_profile_id'))
          ->with('user:id,name')->get()
          ->sortBy(fn ($t) => $t->user->name)
        : collect(),
      'today' => BusinessDate::today()->format('Y-m-d'),
      // Read only here; members are managed on the group page (MVP 05).
      'groupMemberships' => $this->client->groupMemberships()->current()
        ->with('group:id,name,is_active')->orderBy('joined_on')->get(),
    ]);
  }

  public function assign(AssignTrainer $assign): void
  {
    $this->authorize('create', ClientTrainerAssignment::class);

    $today = BusinessDate::today()->format('Y-m-d');
    $this->validate([
      'assignTrainerId' => ['required', 'integer'],
      'assignStartedOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:' . $today],
    ], [
      'assignTrainerId.required' => 'Choose a trainer.',
      'assignStartedOn.before_or_equal' => 'The start date cannot be in the future.',
    ], ['assignStartedOn' => 'start date']);

    $trainer = TrainerProfile::findOrFail((int) $this->assignTrainerId);
    $assign->handle($this->client, $trainer, CarbonImmutable::createFromFormat('!Y-m-d', $this->assignStartedOn));

    $this->reset('assignTrainerId');
    $this->assignStartedOn = $today;
    session()->flash('trainer-status', 'Trainer assigned.');
  }

  public function startEnding($assignmentId): void
  {
    $assignment = $this->findCurrent($assignmentId);
    $this->authorize('update', $assignment);

    $this->resetValidation();
    $this->endingId = $assignment->id;
    $this->endOn = BusinessDate::today()->format('Y-m-d');
    $this->endReason = '';
  }

  public function cancelEnding(): void
  {
    $this->reset('endingId', 'endOn', 'endReason');
  }

  public function end(): void
  {
    $assignment = $this->findCurrent($this->endingId ?? 0);
    $this->authorize('update', $assignment);

    $this->validate([
      'endOn' => [
        'required', 'date_format:Y-m-d',
        'after_or_equal:' . $assignment->started_on->format('Y-m-d'),
        'before_or_equal:' . BusinessDate::today()->format('Y-m-d'),
      ],
      'endReason' => ['nullable', 'string', 'max:' . ClientTrainerAssignment::END_REASON_MAX],
    ], [
      'endOn.after_or_equal' => 'The end date cannot be before the assignment started.',
      'endOn.before_or_equal' => 'The end date cannot be in the future.',
    ], ['endOn' => 'end date', 'endReason' => 'reason']);

    $assignment->forceFill([
      'ended_on' => $this->endOn,
      'end_reason' => trim($this->endReason) ?: null,
      'ended_by' => auth()->id(),
    ])->save();

    $this->reset('endingId', 'endOn', 'endReason');
    session()->flash('trainer-status', 'Assignment ended.');
  }

  private function findCurrent($id): ClientTrainerAssignment
  {
    return $this->client->trainerAssignments()->current()->findOrFail((int) $id);
  }
}
