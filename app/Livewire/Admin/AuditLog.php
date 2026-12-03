<?php

namespace App\Livewire\Admin;

use App\Models\AuditLog as AuditEntry;
use App\Models\User;
use App\Support\BusinessDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Audit history (MVP 16, C80–C83, R56): read-only list of audit entries,
 * newest first, with filters. Filter-only page, so hydrate() re-authorizes.
 */
class AuditLog extends Component
{
  use AuthorizesRequests, WithPagination;

  protected string $paginationTheme = 'bootstrap';

  #[Url(as: 'event', except: '')]
  public string $eventFilter = '';

  #[Url(as: 'type', except: '')]
  public string $typeFilter = '';

  #[Url(as: 'user', except: '')]
  public string $userFilter = '';

  #[Url(as: 'record', except: '')]
  public string $recordId = '';

  #[Url(except: '')]
  public string $from = '';

  #[Url(except: '')]
  public string $to = '';

  public function mount(): void
  {
    $this->authorize('viewAny', AuditEntry::class);
  }

  public function hydrate(): void
  {
    $this->authorize('viewAny', AuditEntry::class);
  }

  public function updating($property): void
  {
    if (in_array($property, ['eventFilter', 'typeFilter', 'userFilter', 'recordId', 'from', 'to'], true)) {
      $this->resetPage('auditPage');
    }
  }

  public function clearFilters(): void
  {
    $this->reset('eventFilter', 'typeFilter', 'userFilter', 'recordId', 'from', 'to');
    $this->resetPage('auditPage');
  }

  public function render()
  {
    $from = BusinessDate::isValid($this->from) ? $this->from : null;
    $to = BusinessDate::isValid($this->to) ? $this->to : null;
    $record = ctype_digit($this->recordId) ? (int) $this->recordId : null;

    $entries = AuditEntry::query()
      ->when($this->eventFilter !== '', fn ($q) => $q->where('event', $this->eventFilter))
      ->when($this->typeFilter !== '', fn ($q) => $q->where('auditable_type', $this->typeFilter))
      ->when($this->userFilter === 'system', fn ($q) => $q->whereNull('user_id'))
      ->when(ctype_digit($this->userFilter), fn ($q) => $q->where('user_id', (int) $this->userFilter))
      ->when($record !== null, fn ($q) => $q->where('auditable_id', $record))
      // Dates are gym days; created_at is stored in UTC.
      ->when($from, fn ($q) => $q->where('created_at', '>=', $this->dayStartUtc($from)))
      ->when($to, fn ($q) => $q->where('created_at', '<', $this->dayStartUtc($to)->addDay()))
      ->with('user:id,name')
      ->orderByDesc('id')
      ->paginate(25, ['*'], 'auditPage');

    return view('livewire.admin.audit-log', [
      'entries' => $entries,
      'events' => AuditEntry::EVENTS,
      'types' => AuditEntry::query()->whereNotNull('auditable_type')->distinct()->orderBy('auditable_type')->pluck('auditable_type'),
      'users' => User::query()->orderBy('name')->get(['id', 'name']),
      'rangeError' => ($this->from !== '' && ! $from) || ($this->to !== '' && ! $to) ? 'Enter valid dates.' : null,
      'filtered' => collect([$this->eventFilter, $this->typeFilter, $this->userFilter, $this->recordId, $this->from, $this->to])->filter(fn ($v) => $v !== '')->isNotEmpty(),
    ])->extends('layouts.app');
  }

  private function dayStartUtc(string $date): CarbonImmutable
  {
    return CarbonImmutable::parse($date, config('gym.timezone'))->utc();
  }
}
