<?php

namespace App\Livewire\TrainingSession;

use App\Actions\TrainingSessions\ScheduleSessions;
use App\Models\TrainerProfile;
use App\Models\TrainingPlan;
use App\Models\TrainingSession;
use App\Support\BusinessDate;
use App\Support\Scheduling\SessionOverlaps;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Sessions card on the plan page (C50–C52, R39–R41): schedule (optionally
 * weekly), reschedule, cancel. Overlaps are a warning the user can accept.
 * Sessions are always loaded through the plan.
 */
class PlanSessions extends Component
{
  use AuthorizesRequests;

  public TrainingPlan $plan;

  /** Session being rescheduled; null when scheduling new ones. */
  #[Locked]
  public ?int $editingId = null;

  public string $workoutId = '';
  public string $trainerId = '';
  public string $sessionDate = '';
  public string $startTime = '';
  public string $duration = '60';
  public string $repeatWeeks = '1';
  public string $notes = '';

  /** Overlap messages from the last save attempt (only names the user can see). */
  public array $overlaps = [];

  #[Locked]
  public ?int $cancellingId = null;

  public string $cancelReason = '';

  public function mount(TrainingPlan $plan): void
  {
    $this->authorize('viewForPlan', [TrainingSession::class, $plan]);

    $this->plan = $plan;
  }

  public function render()
  {
    $today = BusinessDate::today();
    $group = $this->plan->isGroupPlan();
    $sessions = $this->plan->sessions()
      ->with(['workout:id,name', 'trainer.user:id,name', 'canceller:id,name', $group ? 'logs.client' : 'log:id,training_session_id'])
      ->orderBy('session_date')->orderBy('start_time')
      ->get()
      ->each->setRelation('plan', $this->plan);

    $upcoming = $sessions->filter(fn ($s) => $s->session_date->gte($today));
    $user = auth()->user();
    $canManage = $user->can('manageForPlan', [TrainingSession::class, $this->plan]);

    return view('livewire.training-session.plan-sessions', [
      'upcoming' => $upcoming,
      'past' => $sessions->reject(fn ($s) => $s->session_date->gte($today))->reverse(),
      'canManage' => $canManage,
      'canLog' => $group
        ? $this->plan->group && $user->can('createForGroup', [\App\Models\WorkoutLog::class, $this->plan->group])
        : $this->plan->client && $user->can('createForClient', [\App\Models\WorkoutLog::class, $this->plan->client]),
      // Group sessions: each member's log link is checked on its own (WorkoutLogPolicy::view).
      'canViewLogs' => $group
        ? $user->can('view workout logs')
        : $this->plan->client && $user->can('viewForClient', [\App\Models\WorkoutLog::class, $this->plan->client]),
      'workouts' => $canManage ? $this->plan->workouts()->get(['id', 'name']) : collect(),
      'trainers' => $canManage ? TrainerProfile::assignable()->with('user:id,name')->get()->sortBy('user.name') : collect(),
      'today' => $today,
    ]);
  }

  public function openScheduleModal($sessionId = null): void
  {
    $this->authorize('manageForPlan', [TrainingSession::class, $this->plan]);

    $this->resetValidation();
    $this->overlaps = [];
    $this->repeatWeeks = '1';

    if ($sessionId) {
      $session = $this->session($sessionId);
      if (! $session->isChangeable()) {
        throw ValidationException::withMessages(['sessions' => 'Only scheduled sessions from today on can be changed.']);
      }
      $this->editingId = $session->id;
      $this->workoutId = (string) $session->training_plan_workout_id;
      $this->trainerId = (string) $session->trainer_profile_id;
      $this->sessionDate = $session->session_date->format('Y-m-d');
      $this->startTime = $session->start_time;
      $this->duration = (string) $session->duration_minutes;
      $this->notes = (string) $session->notes;
    } else {
      $this->editingId = null;
      $this->workoutId = '';
      $this->trainerId = (string) $this->defaultTrainerId();
      $today = BusinessDate::today();
      $this->sessionDate = ($this->plan->starts_on->gt($today) ? $this->plan->starts_on : $today)->format('Y-m-d');
      $this->startTime = '';
      $this->duration = '60';
      $this->notes = '';
    }
  }

  public function save(ScheduleSessions $action)
  {
    return $this->store($action, false);
  }

  /** Saves despite the overlap warning (C51). */
  public function saveAnyway(ScheduleSessions $action)
  {
    return $this->store($action, true);
  }

  public function startCancel($sessionId): void
  {
    $this->authorize('manageForPlan', [TrainingSession::class, $this->plan]);

    $session = $this->session($sessionId);
    $this->cancellingId = $session->isChangeable() ? $session->id : null;
    $this->cancelReason = '';
    $this->resetValidation();
  }

  public function stopCancel(): void
  {
    $this->cancellingId = null;
  }

  public function cancel()
  {
    $this->authorize('manageForPlan', [TrainingSession::class, $this->plan]);

    $session = $this->session($this->cancellingId);
    if (! $session->isChangeable()) {
      throw ValidationException::withMessages(['cancelReason' => 'Only scheduled sessions from today on can be cancelled.']);
    }
    $this->cancelReason = trim($this->cancelReason);
    $this->validate(['cancelReason' => ['nullable', 'string', 'max:' . TrainingSession::REASON_MAX]]);

    $session->forceFill([
      'status' => TrainingSession::STATUS_CANCELLED,
      'cancel_reason' => $this->cancelReason === '' ? null : $this->cancelReason,
      'cancelled_at' => now(),
      'cancelled_by' => auth()->id(),
    ])->save();

    session()->flash('success', 'Session on ' . $session->session_date->format('M d, Y') . ' cancelled.');

    return redirect()->route('training-plans.show', ['plan' => $this->plan->id]);
  }

  private function store(ScheduleSessions $action, bool $acceptOverlaps)
  {
    $this->authorize('manageForPlan', [TrainingSession::class, $this->plan]);

    $editing = $this->editingId ? $this->session($this->editingId) : null;
    if ($editing && ! $editing->isChangeable()) {
      throw ValidationException::withMessages(['sessionDate' => 'Only scheduled sessions from today on can be changed.']);
    }

    $data = $this->validatedValues((bool) $editing);
    $end = TrainingSession::endTime($data['start'], $data['duration']);
    if ($end === null) {
      throw ValidationException::withMessages(['duration' => 'The session must end by midnight.']);
    }

    $first = BusinessDate::parse($data['date']);
    $dates = $editing ? [$first] : ScheduleSessions::dates($this->plan, $first, $data['weeks']);

    $this->overlaps = [];
    foreach ($dates as $date) {
      array_push($this->overlaps, ...SessionOverlaps::find(
        $this->plan, $data['trainer'], $date->format('Y-m-d'), $data['start'], $end, auth()->user(), $editing?->id
      ));
    }
    if ($this->overlaps && ! $acceptOverlaps) {
      return null; // the modal shows the warning with "Save anyway"
    }

    $values = [
      'training_plan_workout_id' => $data['workout'],
      'trainer_profile_id' => $data['trainer'],
      'start_time' => $data['start'],
      'end_time' => $end,
      'duration_minutes' => $data['duration'],
      'notes' => $data['notes'],
    ];

    if ($editing) {
      $editing->forceFill($values + ['session_date' => $first])->save();
      session()->flash('success', 'Session rescheduled.');
    } else {
      $count = $action->handle($this->plan, $dates, $values);
      $skipped = $data['weeks'] - $count;
      session()->flash('success', $count === 1 ? 'Session scheduled.' : "{$count} weekly sessions scheduled."
        . ($skipped > 0 ? " {$skipped} skipped because they fall after the plan's end date." : ''));
    }

    return redirect()->route('training-plans.show', ['plan' => $this->plan->id]);
  }

  private function validatedValues(bool $editing): array
  {
    $today = BusinessDate::today();
    $min = $this->plan->starts_on->gt($today) ? $this->plan->starts_on : $today;

    $this->notes = trim($this->notes);
    $this->validate([
      'workoutId' => ['nullable', 'integer', Rule::exists('training_plan_workouts', 'id')
        ->where('training_plan_id', $this->plan->id)->whereNull('deleted_at')],
      'trainerId' => ['required', 'integer', Rule::exists('trainer_profiles', 'id')->where('is_active', true)],
      'sessionDate' => array_filter([
        'required', 'date_format:Y-m-d', 'after_or_equal:' . $min->format('Y-m-d'),
        $this->plan->ends_on ? 'before_or_equal:' . $this->plan->ends_on->format('Y-m-d') : null,
      ]),
      'startTime' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
      'duration' => ['required', 'integer', 'min:' . TrainingSession::DURATION_MIN, 'max:' . TrainingSession::DURATION_MAX],
      'repeatWeeks' => $editing ? [] : ['required', 'integer', 'min:1', 'max:' . TrainingSession::REPEAT_MAX_WEEKS],
      'notes' => ['nullable', 'string', 'max:' . TrainingSession::NOTES_MAX],
    ], [
      'sessionDate.after_or_equal' => 'Choose a date from ' . $min->format('M d, Y') . ' (not in the past or before the plan starts).',
      'sessionDate.before_or_equal' => 'The plan ends on ' . $this->plan->ends_on?->format('M d, Y') . '.',
      'startTime.regex' => 'Use a time like 06:30 or 17:00.',
      'trainerId.exists' => 'Choose an active trainer.',
    ], [
      'workoutId' => 'workout', 'trainerId' => 'trainer', 'sessionDate' => 'date', 'startTime' => 'start time',
      'repeatWeeks' => 'number of weeks',
    ]);

    $trainer = TrainerProfile::assignable()->find((int) $this->trainerId);
    if (! $trainer) {
      throw ValidationException::withMessages(['trainerId' => 'Choose an active trainer.']);
    }

    return [
      'workout' => $this->workoutId === '' ? null : (int) $this->workoutId,
      'trainer' => $trainer->id,
      'date' => $this->sessionDate,
      'start' => $this->startTime,
      'duration' => (int) $this->duration,
      'weeks' => $editing ? 1 : (int) $this->repeatWeeks,
      'notes' => $this->notes === '' ? null : $this->notes,
    ];
  }

  private function session($id): TrainingSession
  {
    return $this->plan->sessions()->findOrFail($id);
  }

  /** The user's own trainer profile, else the client's or group's first current trainer. */
  private function defaultTrainerId(): ?int
  {
    $own = TrainerProfile::assignable()->where('user_id', auth()->id())->value('id');
    if ($own) {
      return $own;
    }

    $rows = $this->plan->isGroupPlan()
      ? $this->plan->group?->currentTrainers()
      : $this->plan->client?->trainerAssignments()->current();

    return $rows?->whereHas('trainer', fn ($t) => $t->assignable())->value('trainer_profile_id');
  }
}
