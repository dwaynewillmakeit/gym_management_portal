@extends('documents.layout')
@php use App\Support\Money; @endphp

@section('title', 'Receipt ' . $number)

@section('heading')
  <h1 style="color:#384551">Receipt</h1>
  <div><strong>{{ $number }}</strong></div>
  <div class="muted">{{ \Carbon\Carbon::parse($payment->date_paid)->format('M d, Y') }}</div>
@endsection

@section('content')
  <table>
    <tr>
      <td style="width:50%; vertical-align:top">
        <div class="muted">Received from</div>
        <strong>{{ $membership->client->name }}</strong><br>
        {{ $membership->client->telephone }}@if($membership->client->email)<br>{{ $membership->client->email }}@endif
      </td>
      <td style="width:50%; vertical-align:top" class="right">
        <div class="muted">Payment method</div>
        {{ $payment->methodLabel() ?? 'Not recorded' }}
        @if($payment->reference)<br><span class="muted">Ref.</span> {{ $payment->reference }}@endif
      </td>
    </tr>
  </table>

  <h2>Details</h2>
  <table class="data">
    <thead><tr><th>Description</th><th>Period</th><th class="right">Amount (JMD)</th></tr></thead>
    <tbody>
      <tr>
        <td>{{ $membership->plan_name }} membership</td>
        <td>{{ $membership->start_date->format('M d, Y') }} – {{ $membership->end_date->format('M d, Y') }}</td>
        <td class="right">{{ Money::format($payment->amount) }}</td>
      </tr>
    </tbody>
    <tfoot>
      <tr class="total"><td colspan="2">Total paid</td><td class="right">{{ Money::format($payment->amount) }}</td></tr>
    </tfoot>
  </table>

  @if($membership->refund)
    <div class="note">
      Refunded {{ Money::format($membership->refund->amount) }} on {{ $membership->refund->refunded_on->format('M d, Y') }}
      (membership cancelled).
    </div>
  @elseif($membership->isCancelled())
    <div class="note">This membership was cancelled on {{ $membership->cancelled_at->setTimezone(config('gym.timezone'))->format('M d, Y') }}.</div>
  @endif

  <p class="muted" style="margin-top:16px">Received by {{ $payment->creator?->name ?? 'staff' }}. Thank you!</p>
@endsection
