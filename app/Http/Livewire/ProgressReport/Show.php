<?php

namespace App\Http\Livewire\ProgressReport;

use App\Models\Client;
use App\Models\ProgressReport;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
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

  public Client $client;
  public ProgressReport $progressReport;

  public int $selectedProgressReportId = 0;

  protected string $paginationTheme = 'bootstrap';

  protected array $rules = [
    'progressReport.date' => 'required|date',
    'progressReport.weight' => 'required',
    'progressReport.waist' => 'required',
    'progressReport.thigh' => 'required',
    'progressReport.leg' => 'required',
    'progressReport.arm' => 'required',
    'progressReport.bust' => 'required',
  ];

  public function mount(Client $client): void
  {
    $this->client = $client;
    $this->progressReport = new ProgressReport();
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
    } else {
      $progressReport = new ProgressReport();
      $this->authorize('create', ProgressReport::class);
    }

    $this->progressReport = $progressReport;
  }

  public function save()
  {
    if ($this->progressReport->exists) {
      $this->authorize('update', $this->progressReport);
      abort_unless((int) $this->progressReport->client_id === (int) $this->client->id, 404);
    } else {
      $this->authorize('create', ProgressReport::class);
    }

    $this->validate();

    $this->progressReport->client_id = $this->client->id;
    $this->progressReport->save();

    session()->flash("success", "progress report saved");

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  public function openDeleteProgressReportModal($progressReportId): void
  {
    $this->authorize('delete', $this->findReport($progressReportId));

    $this->selectedProgressReportId = (int) $progressReportId;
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

    session()->flash("success", "progress report deleted");

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  private function findReport($id): ProgressReport
  {
    return $this->client->progressReports()->findOrFail($id);
  }
}
