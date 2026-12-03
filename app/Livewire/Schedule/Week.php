<?php

namespace App\Livewire\Schedule;

use App\Models\TrainerProfile;
use App\Models\TrainingSession;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Week schedule (C53, R39): Monday–Sunday table of the sessions the user may
 * see, with week navigation, a trainer filter and an option to include
 * cancelled sessions.
 */
class Week extends Component
{
  use AuthorizesRequests;

  /** Any date in the week (Y-m-d); '' means this week. */
  #[Url(as: 'week', except: '')]
  public string $week = '';

  #[Url(as: 'trainer', except: '')]
  public string $trainerFilter = '';

  #[Url(as: 'cancelled', except: false)]
  public bool $showCancelled = false;

  public function mount(): void
  {
    $this->authorize('viewAny', TrainingSession::class);
  }

  public function render()
  {
    $user = auth()->user();
    $monday = $this->monday();
    $sunday = $monday->addDays(6);

    $sessions = TrainingSession::query()
      ->visibleTo($user)
      ->whereBetween('session_date', [$monday->format('Y-m-d'), $sunday->format('Y-m-d')])
      ->when(! $this->showCancelled, fn ($q) => $q->notCancelled())
      ->when($this->trainerFilter !== '', fn ($q) => $q->where('trainer_profile_id', (int) $this->trainerFilter))
      ->with(['plan.client:id,name', 'plan.group:id,name', 'workout:id,name', 'trainer.user:id,name'])
      ->orderBy('start_time')
      ->get()
      ->groupBy(fn ($s) => $s->session_date->format('Y-m-d'));

    $days = collect(range(0, 6))->map(fn ($i) => $monday->addDays($i));

    return view('livewire.schedule.week', [
      'days' => $days,
      'sessions' => $sessions,
      'monday' => $monday,
      'sunday' => $sunday,
      'today' => BusinessDate::today(),
      'trainers' => TrainerProfile::query()->with('user:id,name')->get()->sortBy('user.name'),
      'total' => $sessions->flatten()->count(),
    ])->extends('layouts.app');
  }

  public function previousWeek(): void
  {
    $this->week = $this->monday()->subWeek()->format('Y-m-d');
  }

  public function nextWeek(): void
  {
    $this->week = $this->monday()->addWeek()->format('Y-m-d');
  }

  public function thisWeek(): void
  {
    $this->week = '';
  }

  private function monday(): CarbonImmutable
  {
    $date = BusinessDate::isValid($this->week) ? BusinessDate::parse($this->week) : BusinessDate::today();

    return $date->startOfWeek(CarbonImmutable::MONDAY);
  }
}
