<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Billing;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Staff take money and add charges. Discounts and voids are the owner's. */
class BillingController extends Controller
{
    public function pay(Request $request, Booking $booking, Billing $billing): RedirectResponse
    {
        abort_unless($request->user()->role->canBill($booking->type), 403);

        $payment = $billing->pay($booking, $request->validate([
            'kind' => ['required', 'in:payment,refund'],
            'method' => ['required', 'in:'.implode(',', array_keys(config('billing.methods')))],
            'amount' => ['required', 'integer', 'between:1,1000000000'],
            // Money may have reached the bank before today, never after.
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today', 'after_or_equal:'.today()->subYear()->toDateString()],
            'reference' => ['nullable', 'string', 'max:80'],
            'note' => ['nullable', 'string', 'max:200'],
        ]), $request->user());

        return back()->with('success', "{$payment->number()} saved. Print it or download the PDF below.");
    }

    public function charge(Request $request, Booking $booking, Billing $billing): RedirectResponse
    {
        $role = $request->user()->role;
        abort_unless($role->canBill($booking->type), 403);

        $data = $request->validate([
            'category' => ['required', 'in:'.implode(',', array_keys(config('billing.charge_categories')))],
            'description' => ['required', 'string', 'max:120'],
            'qty' => ['required', 'integer', 'between:1,1000'],
            'unit_price' => ['required', 'integer', 'between:1,100000000'],
        ]);
        abort_if($data['category'] === 'discount' && ! $role->managesPrices(), 403);

        $billing->charge($booking, $data, $request->user());

        return back()->with('success', 'Added to the bill.');
    }

    public function voidCharge(Request $request, BookingCharge $charge, Billing $billing): RedirectResponse
    {
        abort_unless($request->user()->role->managesPrices(), 403);
        $billing->voidCharge($charge, $this->reason($request), $request->user());

        return back()->with('success', 'Charge voided.');
    }

    public function voidPayment(Request $request, Payment $payment, Billing $billing): RedirectResponse
    {
        abort_unless($request->user()->role->managesPrices(), 403);
        $billing->voidPayment($payment, $this->reason($request), $request->user());

        return back()->with('success', 'Receipt voided.');
    }

    private function reason(Request $request): string
    {
        return $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'];
    }
}
