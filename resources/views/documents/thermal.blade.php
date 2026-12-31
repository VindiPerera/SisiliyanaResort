<!DOCTYPE html>
<html lang="en" data-paper="{{ $width }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $number }}</title>
{{-- The receipt as it will print. The Print button opens the browser's print window, where staff choose a connected printer. --}}
<style>
    body { box-sizing: border-box; margin: 0 auto; font-family: "DejaVu Sans Mono", "Liberation Mono", monospace; color: #000; }
    /* Tall, narrow letters like a receipt printer's own: 48 (or 32) across the printable width,
       each about 1.5mm wide and 3mm high. They are set large and then squeezed sideways. */
    [data-paper="80"] body { width: 72mm; font-size: 3.3mm; }
    [data-paper="58"] body { width: 48mm; font-size: 3.3mm; }
    [data-paper="a5"] body { width: 128mm; font-size: 5.9mm; }
    [data-paper="a4"] body { width: 180mm; font-size: 8.25mm; }
    pre { margin: 0; font: inherit; line-height: 1.12; width: max-content; transform: scaleX(.75); transform-origin: left top; }
    .paper { overflow: hidden; }
    pre[data-width="58"], [data-paper="58"] pre[data-width="80"] { display: none; }
    [data-paper="58"] pre[data-width="58"] { display: block; }
    /* The logo is gold on black. Shown as dark on white, as it prints. */
    .logo { display: block; width: 30mm; height: 30mm; margin: 0 auto 1mm; filter: grayscale(1) invert(1) brightness(.75) contrast(4); }
    .controls { display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px; font: 13px/1.35 system-ui, sans-serif; }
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
    <div>Press Print, choose your printer, and set margins to None.</div>
</div>
<img class="logo" src="/images/logo.png" alt="">
<div class="paper">
@foreach ($receipts as $paper => $receipt)
<pre data-width="{{ $paper }}">{{ $receipt }}</pre>
@endforeach
</div>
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
</script>
</body>
</html>
