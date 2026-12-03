@extends('layouts/contentNavbarLayout')

@section('title', 'Dashboard')

{{-- ApexCharts for the dashboard money chart (livewire.progress.partials.chart). --}}
@section('vendor-style')
  <link rel="stylesheet" href="{{asset('assets/vendor/libs/apex-charts/apex-charts.css')}}">
@endsection

@section('vendor-script')
  <script src="{{asset('assets/vendor/libs/apex-charts/apexcharts.js')}}"></script>
@endsection

@section('content')
  @livewire('dashboard')
@endsection
