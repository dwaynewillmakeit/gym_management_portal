<?php

namespace App\Livewire\TrainingGroup;

use App\Actions\TrainingGroups\AddGroupMember;
use App\Actions\TrainingGroups\AssignGroupTrainer;
use App\Models\Client;
use App\Models\TrainerProfile;
use App\Models\TrainingGroup;
use App\Models\TrainingGroupMember;
use App\Models\TrainingGroupTrainer;
use App\Models\WorkoutLog;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Group page: trainers and members with history (decisions C34–C37).
 * Member and trainer rows are always loaded through $this->group.
 */
class Show extends Component
{
  use AuthorizesRequests;

  public TrainingGroup $group;

  // Assign trainer
  public string $trainerId = '';
  public string $trainerStartedOn = '';

  // End trainer (inline)
  #[Locked]
  public ?int $endingTrainerId = null;
  public string $trainerEndOn = '';
  public string $trainerEndReason = '';

  // Add member
  public string $memberSearch = '';
  public string $memberJoinedOn = '';

  /** Current members shown before "Show all" (Stitch part 4). */
  public const MEMBER_PREVIEW = 10;

  public bool $showAllMembers = false;

  // Remove member (inline)
  #[Locked]
  public ?int $removingMemberId = null;
  public string $memberLeftOn = '';
  public string $memberLeftReason = '';

  public function mount(TrainingGroup $group): void
  {
    $this->authorize('view', $group);

    $this->group = $group;
    $today = BusinessDate::today()->format('Y-m-d');
    $this->trainerStartedOn = $today;
    $this->memberJoinedOn = $today;
  }

  public function render()
  {
    $canManage = auth()->user()->can('update', $this->group);

    $trainers = $this->group->trainers()
      ->with(['trainer.user:id,name', 'ender:id,name'])
      ->orderByRaw('ended_on is not null')->orderByDesc('started_on')->orderByDesc('id')
      ->get();
    $currentTrainers = $trainers->filter->isCurrent();

    $members = $this->group->members()
      ->with(['client:id,name,telephone,status', 'leaver:id,name'])
      ->orderByRaw('left_on is not null')->orderByDesc('joined_on')->orderByDesc('id')
      ->get();
    $currentMembers = $members->filter->isCurrent()->sortBy(fn ($m) => $m->client->name);

    return view('livewire.training-group.show', [
      'canManage' => $canManage,
      'logUrl' => auth()->user()->can('createForGroup', [WorkoutLog::class, $this->group]) ? $this->group->logUrl() : null,
      'memberLimit' => $this->showAllMembers ? null : self::MEMBER_PREVIEW,
      'canViewTrainers' => auth()->user()->can('viewAny', TrainerProfile::class),
      'currentTrainers' => $currentTrainers,
      'pastTrainers' => $trainers->reject->isCurrent(),
      'currentMembers' => $currentMembers,
      'pastMembers' => $members->reject->isCurrent(),
      'isFull' => $this->group->isFull($currentMembers->count()),
      'trainerOptions' => $canManage && $this->group->is_active
        ? TrainerProfile::assignable()->whereNotIn('id', $currentTrainers->pluck('trainer_profile_id'))
          ->with('user:id,name')->get()->sortBy(fn ($t) => $t->user->name)
        : collect(),
      'searchResults' => $canManage ? $this->searchResults($currentMembers->pluck('client_id')) : collect(),
      'today' => BusinessDate::today()->format('Y-m-d'),
    ])->extends('layouts.app');
  }

  public function assignTrainer(AssignGroupTrainer $assign): void
  {
    $this->authorize('update', $this->group);

    $this->validate([
      'trainerId' => ['required', 'integer'],
      'trainerStartedOn' => $this->startDateRules(),
    ], ['trainerId.required' => 'Choose a trainer.', 'trainerStartedOn.before_or_equal' => 'The start date cannot be in the future.'],
      ['trainerStartedOn' => 'start date']);

    $trainer = TrainerProfile::findOrFail((int) $this->trainerId);
    $assign->handle($this->group, $trainer, CarbonImmutable::createFromFormat('!Y-m-d', $this->trainerStartedOn));

    $this->reset('trainerId');
    session()->flash('group-status', 'Trainer assigned.');
  }

  public function startEndingTrainer($rowId): void
  {
    $row = $this->findCurrentTrainer($rowId);
    $this->authorize('update', $this->group);

    $this->resetValidation();
    $this->endingTrainerId = $row->id;
    $this->trainerEndOn = BusinessDate::today()->format('Y-m-d');
    $this->trainerEndReason = '';
  }

  public function cancelEndingTrainer(): void
  {
    $this->reset('endingTrainerId', 'trainerEndOn', 'trainerEndReason');
  }

  public function endTrainer(): void
  {
    $row = $this->findCurrentTrainer($this->endingTrainerId ?? 0);
    $this->authorize('update', $this->group);

    $this->validate([
      'trainerEndOn' => $this->endDateRules($row->started_on),
      'trainerEndReason' => ['nullable', 'string', 'max:' . TrainingGroupMember::REASON_MAX],
    ], $this->endDateMessages('trainerEndOn'), ['trainerEndOn' => 'end date', 'trainerEndReason' => 'reason']);

    $row->forceFill([
      'ended_on' => $this->trainerEndOn,
      'end_reason' => trim($this->trainerEndReason) ?: null,
      'ended_by' => auth()->id(),
    ])->save();

    $this->reset('endingTrainerId', 'trainerEndOn', 'trainerEndReason');
    session()->flash('group-status', 'Trainer removed from the group.');
  }

  public function addMember($clientId): void
  {
    $this->authorize('update', $this->group);

    $this->validate(['memberJoinedOn' => $this->startDateRules()],
      ['memberJoinedOn.before_or_equal' => 'The join date cannot be in the future.'], ['memberJoinedOn' => 'join date']);

    $client = Client::findOrFail((int) $clientId);
    app(AddGroupMember::class)->handle($this->group, $client, CarbonImmutable::createFromFormat('!Y-m-d', $this->memberJoinedOn));

    $this->reset('memberSearch');
    session()->flash('group-status', "{$client->name} added to the group.");
  }

  public function startRemovingMember($memberId): void
  {
    $member = $this->findCurrentMember($memberId);
    $this->authorize('update', $this->group);

    $this->resetValidation();
    $this->removingMemberId = $member->id;
    $this->memberLeftOn = BusinessDate::today()->format('Y-m-d');
    $this->memberLeftReason = '';
  }

  public function cancelRemovingMember(): void
  {
    $this->reset('removingMemberId', 'memberLeftOn', 'memberLeftReason');
  }

  public function removeMember(): void
  {
    $member = $this->findCurrentMember($this->removingMemberId ?? 0);
    $this->authorize('update', $this->group);

    $this->validate([
      'memberLeftOn' => $this->endDateRules($member->joined_on),
      'memberLeftReason' => ['nullable', 'string', 'max:' . TrainingGroupMember::REASON_MAX],
    ], $this->endDateMessages('memberLeftOn'), ['memberLeftOn' => 'leave date', 'memberLeftReason' => 'reason']);

    $member->forceFill([
      'left_on' => $this->memberLeftOn,
      'left_reason' => trim($this->memberLeftReason) ?: null,
      'left_by' => auth()->id(),
    ])->save();

    $this->reset('removingMemberId', 'memberLeftOn', 'memberLeftReason');
    session()->flash('group-status', 'Member removed from the group.');
  }

  private function startDateRules(): array
  {
    return ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:' . BusinessDate::today()->format('Y-m-d')];
  }

  private function endDateRules(CarbonImmutable $start): array
  {
    return ['required', 'date_format:Y-m-d', 'after_or_equal:' . $start->format('Y-m-d'), 'before_or_equal:' . BusinessDate::today()->format('Y-m-d')];
  }

  private function endDateMessages(string $field): array
  {
    return [
      "{$field}.after_or_equal" => 'The date cannot be before they started.',
      "{$field}.before_or_equal" => 'The date cannot be in the future.',
    ];
  }

  private function searchResults($excludeIds)
  {
    $term = trim($this->memberSearch);
    if (mb_strlen($term) < 2 || ! $this->group->is_active) {
      return collect();
    }

    return Client::active()
      ->whereNotIn('id', $excludeIds)
      ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")
        ->orWhere('email', 'like', "%{$term}%")
        ->orWhere('telephone', 'like', "%{$term}%"))
      ->orderBy('name')
      ->limit(8)
      ->get(['id', 'name', 'email', 'telephone']);
  }

  private function findCurrentTrainer($id): TrainingGroupTrainer
  {
    return $this->group->trainers()->current()->findOrFail((int) $id);
  }

  private function findCurrentMember($id): TrainingGroupMember
  {
    return $this->group->members()->current()->findOrFail((int) $id);
  }
}
