<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Payment;
use App\Support\Receipt;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** Receipts and invoices: a PDF to send to the guest, or a narrow page to print from the browser. */
class DocumentController extends Controller
{
    public function receiptPdf(Request $request, Payment $payment): Response
    {
        return $this->pdf($this->receipt($request, $payment), $payment->number(), 'a5');
    }

    public function receiptPrint(Request $request, Payment $payment): Response
    {
        return $this->printable($this->receipt($request, $payment));
    }

    public function invoicePdf(Request $request, Booking $booking): Response
    {
        return $this->pdf($this->invoice($request, $booking), "INV-{$booking->reference}", 'a4');
    }

    public function invoicePrint(Request $request, Booking $booking): Response
    {
        return $this->printable($this->invoice($request, $booking));
    }

    private function receipt(Request $request, Payment $payment): array
    {
        $booking = $payment->booking;
        $this->allow($request, $booking);
        $refund = $payment->kind === 'refund';

        // The bill as it stood when this money was taken, so a reprint still adds up to its "Total bill".
        $charges = $booking->charges()
            ->where('created_at', '<=', $payment->created_at)
            ->where(fn ($q) => $q->whereNull('voided_at')->orWhere('voided_at', '>', $payment->created_at))
            ->orderBy('id')->get();
        $lines = $charges->map(fn ($c) => [$c->description, $c->qty, $c->unit_price, $c->amount])->all();
        // What is left of the total after the added items is the price of the booking itself.
        $price = $payment->bill_total === null ? 0 : $payment->bill_total - $charges->sum('amount');
        if ($price > 0) {
            array_unshift($lines, [self::describe($booking), 1, $price, $price]);
        }

        return [
            'title' => $refund ? 'Refund receipt' : 'Payment receipt',
            'number' => $payment->number(),
            'date' => $payment->paid_on->format('j M Y'),
            'booking' => $booking,
            'lines' => $lines,
            'payments' => [],
            'totals' => array_filter([
                [$refund ? 'Amount refunded' : 'Amount received', $payment->amount],
                ['Method', config("billing.methods.{$payment->method}")],
                $payment->reference ? ['Reference', $payment->reference] : null,
                $payment->bill_total === null ? null : ['Total bill', $payment->bill_total],
                ['Paid to date', $payment->paid_to_date],
                $payment->bill_total === null ? ['Balance', 'Price to be agreed'] : ['Balance due', max(0, $payment->bill_total - $payment->paid_to_date)],
            ]),
            'note' => $payment->note,
            'staff' => $payment->receiver->name,
            'void' => $payment->voided_at !== null,
        ];
    }

    private function invoice(Request $request, Booking $booking): array
    {
        $this->allow($request, $booking);

        $lines = [];
        if ($booking->total !== null && ! in_array($booking->status, Booking::CALLED_OFF, true)) {
            $lines[] = [self::describe($booking), 1, $booking->total, $booking->total];
        }
        foreach ($booking->charges()->whereNull('voided_at')->get() as $charge) {
            $lines[] = [$charge->description, $charge->qty, $charge->unit_price, $charge->amount];
        }

        $bill = $booking->bill();
        $paid = $booking->paid();

        return [
            'title' => 'Invoice',
            'number' => "INV-{$booking->reference}",
            'date' => today()->format('j M Y'),
            'booking' => $booking,
            'lines' => $lines,
            'payments' => $booking->payments()->whereNull('voided_at')->get()->map(fn (Payment $p) => [
                $p->paid_on->format('j M Y').' · '.$p->number().' · '.config("billing.methods.{$p->method}"),
                $p->kind === 'refund' ? -$p->amount : $p->amount,
            ])->all(),
            'totals' => $bill === null
                ? [['Paid', $paid], ['Total', 'Price to be agreed']]
                : [['Total', $bill], ['Paid', $paid], $bill >= $paid ? ['Balance due', $bill - $paid] : ['Refund due', $paid - $bill]],
            'note' => null,
            'staff' => $request->user()->name,
            'void' => false,
        ];
    }

    private static function describe(Booking $booking): string
    {
        $item = $booking->package?->name ?? $booking->roomType?->name;
        $when = $booking->date->format('j M Y').($booking->end_date ? ' to '.$booking->end_date->format('j M Y') : '')
            .($booking->start_hour === null ? '' : ', '.$booking->timeLabel());

        return implode(' · ', array_filter([['room' => 'Room', 'dayout' => 'Day-out', 'pool' => 'Pool', 'wedding' => 'Wedding', 'table' => 'Table'][$booking->type], $item, $booking->rooms > 1 ? "{$booking->rooms} rooms" : null, $when]));
    }

    private function allow(Request $request, Booking $booking): void
    {
        abort_unless($request->user()->role->canBill($booking->type), 403);
    }

    private function pdf(array $data, string $name, string $paper): Response
    {
        $pdf = new Dompdf(['isRemoteEnabled' => false]);
        $logo = 'data:image/png;base64,'.base64_encode(file_get_contents(public_path('images/logo.png')));
        $pdf->loadHtml(view('documents.pdf', $data + ['resort' => config('resort'), 'logo' => $logo, 'description' => self::describe($data['booking'])])->render());
        $pdf->setPaper($paper);
        $pdf->render();

        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "inline; filename=\"$name.pdf\""]);
    }

    private function printable(array $data): Response
    {
        $data += ['resort' => config('resort'), 'description' => self::describe($data['booking'])];
        $receipts = [];
        foreach (Receipt::PAPERS as $width => $cols) {
            $receipts[$width] = implode("\n", Receipt::lines($data, $cols));
        }

        return response()->view('documents.thermal', ['number' => $data['number'], 'receipts' => $receipts, 'width' => config('billing.receipt_width')]);
    }
}
