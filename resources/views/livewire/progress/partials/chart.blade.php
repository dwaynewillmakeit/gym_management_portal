{{-- One ApexCharts chart. Expects $options (ApexCharts config) and $key (changes when the data changes, so the chart is rebuilt). --}}
<div wire:key="chart-{{ $key }}" wire:ignore
     x-data="{ chart: null }"
     x-init="const draw = () => { chart = new ApexCharts($el, @js($options)); chart.render(); };
             window.ApexCharts ? draw() : window.addEventListener('load', draw, { once: true });"></div>
