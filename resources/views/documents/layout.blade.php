{{-- Shared PDF layout (MVP 14): plain HTML + inline CSS for dompdf, in the theme's colours. --}}
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>@yield('title')</title>
  <style>
    @page { margin: 28px 32px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #566a7f; }
    h1 { font-size: 18px; color: #696cff; margin: 0; }
    h2 { font-size: 14px; color: #384551; margin: 18px 0 6px; }
    .muted { color: #8592a3; }
    .header { border-bottom: 2px solid #696cff; padding-bottom: 8px; margin-bottom: 14px; }
    .header td { vertical-align: top; }
    table { width: 100%; border-collapse: collapse; }
    table.data th { text-align: left; font-size: 10px; text-transform: uppercase; color: #8592a3; border-bottom: 1px solid #d9dee3; padding: 5px 4px; }
    table.data td { border-bottom: 1px solid #eceef1; padding: 5px 4px; }
    .right { text-align: right; }
    .total td { font-weight: bold; color: #384551; border-top: 2px solid #d9dee3; }
    .note { background: #fff2d6; color: #ab7e2d; padding: 6px 8px; margin-top: 10px; }
    .footer { margin-top: 22px; font-size: 9px; color: #a1acb8; text-align: center; }
  </style>
</head>
<body>
  <table class="header">
    <tr>
      <td>
        <h1>{{ config('gym.name') }}</h1>
        <div class="muted">
          {{ collect([config('gym.address'), config('gym.phone'), config('gym.email')])->filter()->implode(' · ') }}
        </div>
      </td>
      <td class="right">@yield('heading')</td>
    </tr>
  </table>

  @yield('content')

  <div class="footer">Generated {{ \App\Support\BusinessDate::today()->format('M d, Y') }} · {{ config('gym.name') }}</div>
</body>
</html>
