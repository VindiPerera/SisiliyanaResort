<!DOCTYPE html>
<html lang="en" data-paper="{{ $width }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $number }}</title>
{{-- "Print" sends ESC/POS text straight to the USB printer, which uses its own font. The page is the preview,
     and what the browser prints on A4/A5 or when the printer cannot be reached. --}}
<style>
    body { box-sizing: border-box; margin: 0 auto; font-family: monospace; color: #000; }
    /* 48 (or 32) characters fill the printable width. */
    [data-paper="80"] body { width: 72mm; font-size: 2.45mm; }
    [data-paper="58"] body { width: 48mm; font-size: 2.45mm; }
    [data-paper="a5"] body { width: 128mm; font-size: 4.3mm; }
    [data-paper="a4"] body { width: 180mm; font-size: 6mm; }
    pre { margin: 0; font: inherit; line-height: 1.3; }
    pre[data-width="58"], [data-paper="58"] pre[data-width="80"] { display: none; }
    [data-paper="58"] pre[data-width="58"] { display: block; }
    /* The logo is gold on black. Shown as dark on white, as it prints. */
    .logo { display: block; width: 30mm; height: 30mm; margin: 0 auto 1mm; filter: grayscale(1) invert(1) brightness(.75) contrast(4); }
    .controls { display: flex; flex-direction: column; gap: 6px; margin-bottom: 10px; font: 13px/1.35 system-ui, sans-serif; }
    button, select { width: 100%; padding: 10px; font: inherit; cursor: pointer; }
    #status:empty { display: none; }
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
    <button type="button" id="browser">Print with the browser instead</button>
    <div id="status" role="status"></div>
</div>
<img class="logo" src="/images/logo.png" alt="">
@foreach ($receipts as $paper => $receipt)
<pre data-width="{{ $paper }}">{{ $receipt['text'] }}</pre>
@endforeach
<script>
    const root = document.documentElement;
    const select = document.getElementById('paper');
    const status = document.getElementById('status');
    const raw = @json(array_map(fn ($receipt) => $receipt['raw'], $receipts));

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

    const isPrinter = (device) => device.configurations.some((c) => c.interfaces.some((i) => i.alternate.interfaceClass === 7));
    const pairedPrinter = async () => (await navigator.usb.getDevices()).find(isPrinter);

    async function send(device, bytes) {
        await device.open();
        try {
            if (!device.configuration) await device.selectConfiguration(1);
            const usb = device.configuration.interfaces.find((i) => i.alternate.interfaceClass === 7);
            const out = usb.alternate.endpoints.find((e) => e.direction === 'out');
            await device.claimInterface(usb.interfaceNumber);
            await device.transferOut(out.endpointNumber, bytes);
        } finally {
            await device.close();
        }
    }

    async function print() {
        const paper = root.dataset.paper;
        if (paper.startsWith('a') || !navigator.usb) return window.print();

        status.textContent = '';
        try {
            // The first time, Chrome asks which device is the printer and remembers the answer.
            const device = await pairedPrinter() ?? await navigator.usb.requestDevice({ filters: [{ classCode: 7 }] });
            await send(device, Uint8Array.from(atob(raw[paper]), (c) => c.charCodeAt(0)));
            status.textContent = 'Sent to the printer.';
        } catch (error) {
            status.textContent = `Could not print: ${error.message}`;
        }
    }

    // Each computer remembers the printer it has.
    choose(localStorage.getItem('receiptPaper') ?? root.dataset.paper);
    select.addEventListener('change', () => { choose(select.value); localStorage.setItem('receiptPaper', select.value); });
    window.addEventListener('beforeprint', fit);
    document.getElementById('print').addEventListener('click', print);
    document.getElementById('browser').addEventListener('click', () => window.print());
    window.addEventListener('load', async () => {
        if (!navigator.usb) {
            status.textContent = 'Direct printing needs Chrome or Edge on an https:// address. This will print with the browser font.';
            window.print();
        } else if (!root.dataset.paper.startsWith('a') && await pairedPrinter()) {
            print();
        } else {
            status.textContent = 'Press Print. The first time, choose the receipt printer.';
        }
    });
</script>
</body>
</html>
