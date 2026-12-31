@php($money = fn ($v) => is_int($v) ? number_format($v) : $v)
<!DOCTYPE html>
<html lang="en" data-paper="{{ $width }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $number }}</title>
{{-- One layout, several paper sizes. Thermal widths are the printable area: 80mm paper prints 72mm, 58mm prints 48mm. --}}
<style>
    body { box-sizing: border-box; margin: 0 auto; font: 12px/1.35 ui-monospace, "DejaVu Sans Mono", monospace; color: #000; overflow-wrap: anywhere; }
    [data-paper="80"] body { width: 72mm; padding: 2mm 1mm; }
    [data-paper="58"] body { width: 48mm; padding: 2mm 1mm; font-size: 10px; }
    [data-paper="a5"] body { width: 128mm; font-size: 14px; }
    [data-paper="a4"] body { width: 180mm; font-size: 15px; }
    h1 { font-size: 1.25em; margin: 0; text-align: center; }
    .c { text-align: center; }
    .row { display: flex; justify-content: space-between; gap: 6px; }
    .row span:last-child { text-align: right; white-space: nowrap; }
    hr { border: 0; border-top: 1px dashed #000; }
    .controls { display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px; }
    button, select { width: 100%; padding: 10px; font: inherit; cursor: pointer; }
    @media screen { body { margin-top: 12px; } }
    @media print { .controls { display: none; } }
</style>
<style id="page"></style>
</head>
<body>
<div class="controls">
    <label for="paper">Paper size</label>
    <select id="paper">
        <option value="80">80mm receipt printer</option>
        <option value="58">58mm receipt printer</option>
        <option value="a5">A5 sheet</option>
        <option value="a4">A4 sheet</option>
    </select>
    <button type="button" id="print">Print</button>
</div>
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
<script>
    const root = document.documentElement;
    const select = document.getElementById('paper');

    // A roll has no page length, so the page is made exactly as long as the receipt.
    function fit() {
        const paper = root.dataset.paper;
        // The on-screen controls are not printed, so they are not counted.
        const controls = document.querySelector('.controls');
        const hidden = controls.offsetHeight ? controls.offsetHeight + 10 : 0;
        const length = Math.ceil((document.body.getBoundingClientRect().height - hidden) * 25.4 / 96) + 4;
        document.getElementById('page').textContent = paper.startsWith('a')
            ? `@page { size: ${paper.toUpperCase()}; margin: 10mm; }`
            : `@page { size: ${paper}mm ${length}mm; margin: 0; }`;
    }

    function choose(paper) {
        if ([...select.options].some((o) => o.value === paper)) root.dataset.paper = paper;
        select.value = root.dataset.paper;
    }

    // Each computer remembers the printer it has.
    choose(localStorage.getItem('receiptPaper') ?? root.dataset.paper);
    select.addEventListener('change', () => { choose(select.value); localStorage.setItem('receiptPaper', select.value); });
    window.addEventListener('beforeprint', fit);
    document.getElementById('print').addEventListener('click', () => window.print());
    window.addEventListener('load', () => window.print());
</script>
</body>
</html>
