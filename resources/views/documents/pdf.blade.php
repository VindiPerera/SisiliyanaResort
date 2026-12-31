@php($money = fn ($v) => is_int($v) ? ($v < 0 ? '- ' : '').'LKR '.number_format(abs($v)) : $v)
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>{{ $number }}</title>
<style>
    @page { margin: 36px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c160a; }
    table { width: 100%; border-collapse: collapse; }
    td, th { padding: 6px 4px; text-align: left; vertical-align: top; }
    .r { text-align: right; }
    .lines th { border-bottom: 2px solid #7a5c0e; font-size: 10px; text-transform: uppercase; }
    .lines td { border-bottom: 1px solid #e8dfc4; }
    h1 { font-size: 18px; margin: 18px 0 4px; color: #7a5c0e; }
    h2 { font-size: 12px; margin: 16px 0 4px; }
    .muted { color: #5b5134; }
    .void { position: fixed; top: 35%; left: 0; width: 100%; text-align: center; font-size: 90px; color: #d9a29a; }
</style>
</head>
<body>
@if ($void)<div class="void">VOID</div>@endif
<table>
    <tr>
        <td style="width:70px"><img src="{{ $logo }}" width="60" alt=""></td>
        <td><b style="font-size:16px">{{ $resort['name'] }}</b><br><span class="muted">{{ $resort['address'] }}<br>{{ $resort['phone'] }} · {{ $resort['email'] }}</span></td>
    </tr>
</table>
<h1>{{ $title }}</h1>
<table>
    <tr><td><b>{{ $number }}</b><br>{{ $date }}<br>Booking {{ $booking->reference }}</td>
        <td class="r"><b>{{ $booking->name }}</b><br>{{ $booking->phone }}<br>{{ $booking->email }}</td></tr>
</table>
@unless ($lines)<p>{{ $description }}</p>@endunless

@if ($lines)
<table class="lines">
    <tr><th>Description</th><th class="r">Qty</th><th class="r">Price</th><th class="r">Amount</th></tr>
    @foreach ($lines as [$text, $qty, $unit, $amount])
    <tr><td>{{ $text }}</td><td class="r">{{ $qty }}</td><td class="r">{{ $money((int) $unit) }}</td><td class="r">{{ $money((int) $amount) }}</td></tr>
    @endforeach
</table>
@endif

@if ($payments)
<h2>Payments</h2>
<table class="lines">
    @foreach ($payments as [$text, $amount])
    <tr><td>{{ $text }}</td><td class="r">{{ $money($amount) }}</td></tr>
    @endforeach
</table>
@endif

<table style="width:60%; margin-left:40%; margin-top:14px">
    @foreach ($totals as [$label, $value])
    <tr><td>{{ $label }}</td><td class="r"><b>{{ $money($value) }}</b></td></tr>
    @endforeach
</table>

@if ($note)<p>{{ $note }}</p>@endif
<p class="muted" style="margin-top:30px">Issued by {{ $staff }}. Thank you for staying with us.</p>
</body>
</html>
