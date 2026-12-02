<?php

namespace App\Livewire\ProgressReport;

use App\Livewire\Forms\ProgressReportForm;
use App\Models\Client;
use App\Models\ProgressReport;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Progress reports table + add/edit/delete modals, nested in the client profile.
 * Every record is loaded through $this->client so one client's page can never
 * read or change another client's reports.
 */
class Show extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public Client $client;

  /** The report open in the add/edit modal, or null when adding. */
  #[Locked]
  public ?int $progressReportId = null;

  /** The report the delete modal is asking about. */
  #[Locked]
  public int $selectedProgressReportId = 0;

  public ProgressReportForm $form;

  public function mount(Client $client): void
  {
    $this->client = $client;
  }

  public function render()
  {
    $canView = auth()->user()->can('viewAny', ProgressReport::class);

    $progressReports = $canView
      ? $this->client->progressReports()
        ->orderBy('date', 'desc')
        ->paginate(10, ['*'], 'progressReportPage')
      : null;

    return view('livewire.progress-report.show', [
      'canView' => $canView,
      'progressReports' => $progressReports,
    ]);
  }

  public function openAddEditProgressReportModal($progressReportId = null): void
  {
    $this->resetValidation();

    if ($progressReportId) {
      $progressReport = $this->findReport($progressReportId);
      $this->authorize('update', $progressReport);

      $this->progressReportId = $progressReport->id;
      $this->form->setProgressReport($progressReport);
    } else {
      $this->authorize('create', ProgressReport::class);

      $this->progressReportId = null;
      $this->form->reset();
    }
  }

  public function save()
  {
    if ($this->progressReportId) {
      $progressReport = $this->findReport($this->progressReportId);
      $this->authorize('update', $progressReport);
    } else {
      $progressReport = new ProgressReport();
      $this->authorize('create', ProgressReport::class);
    }

    $this->form->validate();

    $progressReport->forceFill($this->form->only(ProgressReportForm::FIELDS));
    $progressReport->client_id = $this->client->id;
    $progressReport->save();

    session()->flash('success', 'progress report saved');

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  public function openDeleteProgressReportModal($progressReportId): void
  {
    $progressReport = $this->findReport($progressReportId);

    $this->authorize('delete', $progressReport);

    $this->selectedProgressReportId = $progressReport->id;
  }

  public function closeDeleteProgressReportModal(): void
  {
    $this->selectedProgressReportId = 0;
  }

  public function delete($progressReportId)
  {
    $progressReport = $this->findReport($progressReportId);

    $this->authorize('delete', $progressReport);

    $progressReport->delete();

    session()->flash('success', 'progress report deleted');

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  private function findReport($id): ProgressReport
  {
    return $this->client->progressReports()->findOrFail($id);
  }
}
