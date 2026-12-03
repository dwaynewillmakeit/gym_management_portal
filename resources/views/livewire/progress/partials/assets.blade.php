{{-- ApexCharts (already shipped for the dashboard) and the print layout for progress pages (C62). --}}
@assets
  <link rel="stylesheet" href="{{ asset('assets/vendor/libs/apex-charts/apex-charts.css') }}">
  <script src="{{ asset('assets/vendor/libs/apex-charts/apexcharts.js') }}"></script>
  <style>
    @media print {
      .layout-menu, .layout-navbar, .content-footer, .alert-dismissible, .d-print-none { display: none !important; }
      .layout-page, .content-wrapper { padding: 0 !important; margin: 0 !important; }
      .container-xxl { max-width: none !important; padding: 0 !important; }
      .card { box-shadow: none !important; border: 1px solid #d9dee3; break-inside: avoid; }
    }
  </style>
@endassets
