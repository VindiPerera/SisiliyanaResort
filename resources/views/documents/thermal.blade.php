@php($money = fn ($v) => is_int($v) ? number_format($v) : $v)
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $number }}</title>
<style>
    @page { size: {{ $width }}mm auto; margin: 0; }
    body { margin: 0 auto; padding: 3mm; width: {{ $width - 8 }}mm; font: 12px/1.35 ui-monospace, "DejaVu Sans Mono", monospace; color: #000; }
    h1 { font-size: 15px; margin: 0; text-align: center; }
    .c { text-align: center; }
    .row { display: flex; justify-content: space-between; gap: 6px; }
    .row span:last-child { text-align: right; white-space: nowrap; }
    hr { border: 0; border-top: 1px dashed #000; }
    button { display: block; width: 100%; padding: 10px; margin-bottom: 8px; font: inherit; cursor: pointer; }
    @media print { button { display: none; } }
</style>
</head>
<body>
<button type="button" onclick="window.print()">Print</button>
<h1>{{ $resort['name'] }}</h1>
<div class="c">{{ $resort['address'] }}<br>{{ $resort['phone'] }}</div>
<hr>
<div class="c"><b>{{ strtoupper($title) }}{{ $void ? ' — VOID' : '' }}</b></div>
<div class="row"><span>{{ $number }}</span><span>{{ $date }}</span></div>
<div>Booking {{ $booking->reference }}<br>{{ $booking->name }} · {{ $booking->phone }}<br>{{ $description }}</div>
<hr>
@foreach ($lines as [$text, $qty, $unit, $amount])
<div>{{ $text }}</div>
<div class="row"><span>{{ $qty }} x {{ number_format($unit) }}</span><span>{{ number_format($amount) }}</span></div>
@endforeach
@if ($lines)<hr>@endif
@foreach ($payments as [$text, $amount])
<div class="row"><span style="white-space:normal">{{ $text }}</span><span>{{ number_format($amount) }}</span></div>
@endforeach
@if ($payments)<hr>@endif
@foreach ($totals as [$label, $value])
<div class="row"><span>{{ $label }}{{ is_int($value) ? ' (LKR)' : '' }}</span><span><b>{{ $money($value) }}</b></span></div>
@endforeach
@if ($note)<div>{{ $note }}</div>@endif
<hr>
<div class="c">Served by {{ $staff }}<br>Thank you. Come again.</div>
<script>window.addEventListener('load', () => window.print());</script>
</body>
</html>
