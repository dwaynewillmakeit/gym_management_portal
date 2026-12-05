{{-- One report figure card (Stitch part 5). Expects $label, $value, $hint, $icon (Boxicons name), $colour (Sneat colour) and optional $valueClass and $short (phone value). --}}
<div class="card h-100">
  <div class="card-body p-3 p-sm-4">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
      <small class="text-muted text-uppercase fw-semibold">{{ $label }}</small>
      <span class="avatar avatar-sm flex-shrink-0 d-none d-sm-inline-flex"><span class="avatar-initial rounded bg-label-{{ $colour }}"><i class="bx {{ $icon }}"></i></span></span>
    </div>
    @if(isset($short))
      <h4 class="mb-1 text-nowrap {{ $valueClass ?? '' }}"><span class="d-none d-sm-inline">{{ $value }}</span><span class="d-sm-none">{{ $short }}</span></h4>
    @else
      <h4 class="mb-1 text-nowrap {{ $valueClass ?? '' }}">{{ $value }}</h4>
    @endif
    <small class="text-muted d-block">{{ $hint }}</small>
  </div>
</div>
