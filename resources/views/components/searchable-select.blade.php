{{--
  Searchable dropdown (C95): a Bootstrap form-select look with a filter box, for lists with many entries.
  No package: Alpine (bundled with Livewire). Options are rendered here, so Livewire re-renders keep them current.

  Props:
    model        Livewire property to bind (entangled; add live=true to send each pick at once). Optional.
    options      [value => label], or grouped: [group label => [value => label]] (set grouped=true).
    placeholder  Text when nothing is chosen.
    id           Id of the toggle button (for <label for>).
  Fires a "picked" DOM event with detail.value on every choice, e.g. x-on:picked="...".
--}}
@props([
  'model' => null,
  'live' => false,
  'options' => [],
  'grouped' => false,
  'placeholder' => 'Choose…',
  'id' => null,
  'invalid' => false,
  'size' => null,
  'searchPlaceholder' => 'Type to search…',
])
@php
  $uid = $id ?? 'ss-' . substr(md5((string) $model . json_encode($options)), 0, 8);
  $groups = $grouped ? $options : ['' => $options];
@endphp
<div {{ $attributes->merge(['class' => 'position-relative']) }}
     x-data="{
       open: false, q: '', active: -1,
       value: @if($model) $wire.entangle('{{ $model }}'){{ $live ? '.live' : '' }} @else '' @endif,
       items() { return [...this.$refs.list.querySelectorAll('[data-value]')] },
       shown() { return this.items().filter(el => ! el.hidden) },
       label() {
         const v = String(this.value ?? '');
         const el = v === '' ? null : this.items().find(el => el.dataset.value === v);
         return el ? el.dataset.label : null;
       },
       show() { this.open = true; this.q = ''; this.filter(); this.$nextTick(() => this.$refs.search.focus()) },
       close() { this.open = false; this.active = -1 },
       filter() {
         const t = this.q.trim().toLowerCase();
         this.items().forEach(el => el.hidden = t !== '' && ! el.dataset.search.includes(t));
         this.$refs.list.querySelectorAll('[data-group]').forEach(g => g.hidden = ! g.querySelector('[data-value]:not([hidden])'));
         this.active = this.shown().length ? 0 : -1;
       },
       move(step) {
         const list = this.shown();
         if (! list.length) return;
         this.active = (this.active + step + list.length) % list.length;
         list[this.active].scrollIntoView({ block: 'nearest' });
       },
       pick(el) {
         if (! el) return;
         this.value = el.dataset.value;
         this.close();
         this.$refs.button.focus();
         this.$dispatch('picked', { value: el.dataset.value });
       },
     }"
     x-on:click.outside="close()"
     x-on:keydown.escape="if (open) { $event.stopPropagation(); close(); }">
  <button type="button" x-ref="button" id="{{ $uid }}"
          class="form-select text-start {{ $size ? 'form-select-'.$size : '' }} {{ $invalid ? 'is-invalid' : '' }}"
          aria-haspopup="listbox" :aria-expanded="open"
          x-on:click="open ? close() : show()" x-on:keydown.down.prevent="show()">
    {{-- wire:ignore(.self): Alpine owns the label and the open state; Livewire re-renders must not reset them. --}}
    <span class="d-block text-truncate" wire:ignore :class="{ 'text-muted': label() === null }" x-text="label() ?? @js($placeholder)">{{ $placeholder }}</span>
  </button>

  <div class="dropdown-menu w-100 p-2 shadow" wire:ignore.self :class="{ 'show': open }" style="max-height: 20rem; overflow-y: auto; z-index: 1080">
    <input type="search" x-ref="search" class="form-control form-control-sm mb-2" placeholder="{{ $searchPlaceholder }}"
           aria-label="Search the list" autocomplete="off"
           x-model="q" x-on:input="filter()"
           x-on:keydown.down.prevent="move(1)" x-on:keydown.up.prevent="move(-1)"
           x-on:keydown.enter.prevent="pick(shown()[active])">
    <ul class="list-unstyled mb-0" x-ref="list" role="listbox">
      @foreach($groups as $group => $entries)
        <li data-group>
          @if($group !== '')<h6 class="dropdown-header px-2 py-1 text-uppercase small">{{ $group }}</h6>@endif
          <ul class="list-unstyled mb-1">
            @foreach($entries as $value => $label)
              <li data-value="{{ $value }}" data-label="{{ $label }}" data-search="{{ \Illuminate\Support\Str::lower($label . ' ' . $group) }}" wire:key="{{ $uid }}-{{ $value }}">
                <button type="button" role="option" class="dropdown-item rounded text-wrap"
                        :class="{ 'active': shown()[active] === $el.parentElement, 'fw-semibold': String(value ?? '') === @js((string) $value) }"
                        x-on:click="pick($el.parentElement)">{{ $label }}</button>
              </li>
            @endforeach
          </ul>
        </li>
      @endforeach
    </ul>
    <div class="px-2 py-1 text-muted small" x-show="q !== '' && active === -1">No matches.</div>
  </div>
</div>
