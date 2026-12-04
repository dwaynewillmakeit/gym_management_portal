{{-- Finance section pills (C99). Expects $active: summary | income | expenses | categories. Each pill shows only when the user may open that page; the row needs at least two. --}}
@php
  $user = auth()->user();
  $financeSections = collect([
    'summary' => ['Summary', 'finance.summary', $user->can('view finance summary')],
    'income' => ['Other Income', 'finance.income', $user->can('viewAny', [\App\Models\FinanceTransaction::class, \App\Enums\FinanceType::Income])],
    'expenses' => ['Expenses', 'finance.expenses', $user->can('viewAny', [\App\Models\FinanceTransaction::class, \App\Enums\FinanceType::Expense])],
    'categories' => ['Categories', 'finance.categories', $user->can('viewAny', \App\Models\FinanceCategory::class)],
  ])->filter(fn ($s) => $s[2]);
@endphp
@if($financeSections->count() > 1)
  <ul class="nav nav-pills flex-nowrap overflow-auto {{ $class ?? 'border-top pt-3 mt-3' }}" aria-label="Finance sections">
    @foreach($financeSections as $key => [$label, $route])
      <li class="nav-item">
        <a class="nav-link text-nowrap {{ $key === $active ? 'active' : '' }}" href="{{ route($route) }}" @if($key === $active) aria-current="page" @endif>{{ $label }}</a>
      </li>
    @endforeach
  </ul>
@endif
