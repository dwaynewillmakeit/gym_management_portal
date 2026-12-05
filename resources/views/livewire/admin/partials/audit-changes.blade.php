{{-- Changed fields of one audit entry, folded behind a link. Expects $entry and $suffix (keeps collapse ids unique between the table and the phone list). --}}
@php($fields = $entry->changedFields())
@if($fields === [])
  <span class="text-muted">—</span>
@else
  <button type="button" class="btn btn-sm btn-link p-0 text-start" data-bs-toggle="collapse" data-bs-target="#audit-changes-{{ $entry->id }}{{ $suffix }}"
          aria-expanded="false" aria-controls="audit-changes-{{ $entry->id }}{{ $suffix }}">
    {{ count($fields) }} {{ count($fields) === 1 ? 'field' : 'fields' }}: {{ Str::limit(collect($fields)->map(fn ($f) => Str::headline($f))->implode(', '), 60) }}
  </button>
  <div class="collapse mt-2" id="audit-changes-{{ $entry->id }}{{ $suffix }}" wire:ignore.self>
    <div class="table-responsive">
      <table class="table table-sm table-bordered mb-0">
        <thead><tr><th>Field</th><th>Old</th><th>New</th></tr></thead>
        <tbody>
        @foreach($fields as $field)
          @php($old = $entry->old_values[$field] ?? null)
          @php($new = $entry->new_values[$field] ?? null)
          <tr>
            <td class="text-nowrap">{{ Str::headline($field) }}</td>
            <td class="text-break">{{ is_array($old) ? implode(', ', $old) : ($old === null || $old === '' ? '—' : (is_bool($old) ? ($old ? 'Yes' : 'No') : Str::limit((string) $old, 200))) }}</td>
            <td class="text-break">{{ is_array($new) ? implode(', ', $new) : ($new === null || $new === '' ? '—' : (is_bool($new) ? ($new ? 'Yes' : 'No') : Str::limit((string) $new, 200))) }}</td>
          </tr>
        @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif
