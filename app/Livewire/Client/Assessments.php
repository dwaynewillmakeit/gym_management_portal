<?php

namespace App\Livewire\Client;

use App\Livewire\Forms\AssessmentForm;
use App\Models\BodyAssessment;
use App\Models\Client;
use App\Support\Assessments\Metrics;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Assessment history on the client profile (replaces the progress report
 * section). Every record is loaded through $this->client, so one client's
 * page can never read or change another client's assessments.
 */
class Assessments extends Component
{
  use WithPagination, AuthorizesRequests;

  protected string $paginationTheme = 'bootstrap';

  public Client $client;

  /** The assessment open in the add/edit modal, or null when adding. */
  #[Locked]
  public ?int $assessmentId = null;

  /** The assessment the delete modal is asking about. */
  #[Locked]
  public int $selectedAssessmentId = 0;

  public AssessmentForm $form;

  public function mount(Client $client): void
  {
    $this->client = $client;
  }

  public function render()
  {
    $canView = auth()->user()->can('viewAny', BodyAssessment::class);

    $assessments = null;
    $initial = null;
    $latest = null;
    if ($canView) {
      $assessments = $this->client->bodyAssessments()
        ->with('creator:id,name')
        ->orderByDesc('assessed_on')->orderByDesc('id')
        ->paginate(10, ['*'], 'assessmentPage');

      $initial = $this->client->bodyAssessments()->where('is_initial', true)->orderBy('assessed_on')->first()
        ?? $this->client->bodyAssessments()->orderBy('assessed_on')->orderBy('id')->first();
      $latest = $this->client->bodyAssessments()->orderByDesc('assessed_on')->orderByDesc('id')->first();
      if ($latest && $initial && $latest->is($initial)) {
        $latest = null; // only one assessment: nothing to compare yet
      }
    }

    return view('livewire.client.assessments', [
      'canView' => $canView,
      'assessments' => $assessments,
      'initial' => $initial,
      'latest' => $latest,
      'metrics' => Metrics::ALL,
    ]);
  }

  public function openAddEditModal($assessmentId = null): void
  {
    if ($assessmentId) {
      $assessment = $this->findAssessment($assessmentId);
      $this->authorize('update', $assessment);
      $this->assessmentId = $assessment->id;
      $this->form->setAssessment($assessment);
    } else {
      $this->authorize('create', BodyAssessment::class);
      $this->assessmentId = null;
      $this->form->setAssessment(null);
    }
  }

  public function save()
  {
    if ($this->assessmentId) {
      $assessment = $this->findAssessment($this->assessmentId);
      $this->authorize('update', $assessment);
    } else {
      $this->authorize('create', BodyAssessment::class);
      $assessment = new BodyAssessment();
      $assessment->client_id = $this->client->id;
      // The first assessment a client gets is their initial one.
      $assessment->is_initial = ! $this->client->bodyAssessments()->exists();
    }

    $assessment->forceFill($this->form->payload())->save();

    session()->flash('success', 'Assessment saved.');

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  public function openDeleteModal($assessmentId): void
  {
    $assessment = $this->findAssessment($assessmentId);
    $this->authorize('delete', $assessment);
    $this->selectedAssessmentId = $assessment->id;
  }

  public function closeDeleteModal(): void
  {
    $this->selectedAssessmentId = 0;
  }

  public function delete()
  {
    $assessment = $this->findAssessment($this->selectedAssessmentId);
    $this->authorize('delete', $assessment);

    $assessment->delete(); // soft delete, deleted_by recorded

    session()->flash('success', 'Assessment deleted.');

    return redirect()->route('clients.show', ['client' => $this->client->id]);
  }

  private function findAssessment($id): BodyAssessment
  {
    return $this->client->bodyAssessments()->findOrFail((int) $id);
  }
}
