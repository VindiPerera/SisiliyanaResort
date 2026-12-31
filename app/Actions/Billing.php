<?php

namespace App\Actions;

use App\Models\Booking;
use App\Models\BookingCharge;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every change to a booking's money goes through here. Each one locks the booking first,
 * so two people at two desks cannot both collect the same balance.
 */
class Billing
{
    public function pay(Booking $booking, array $data, User $user): Payment
    {
        return $this->locked($booking, function (Booking $booking) use ($data, $user) {
            $amount = (int) $data['amount'];
            $bill = $booking->bill();
            $paid = $booking->paid();

            if ($data['kind'] === 'refund') {
                if ($amount > $paid) {
                    self::fail('amount', 'Only LKR '.number_format($paid).' has been received, so no more than that can be refunded.');
                }
            } elseif ($bill !== null && $amount > $bill - $paid) {
                self::fail('amount', $bill > $paid ? 'The balance is LKR '.number_format($bill - $paid).'. Enter that or less.' : 'Nothing is owing on this booking.');
            }

            $payment = $booking->payments()->create($data + [
                'bill_total' => $bill,
                'paid_to_date' => $paid + ($data['kind'] === 'refund' ? -$amount : $amount),
                'received_by' => $user->id,
            ]);
            $booking->log(ucfirst($data['kind']).' LKR '.number_format($amount).' ('.$payment->number().')');

            return $payment;
        });
    }

    public function charge(Booking $booking, array $data, User $user): void
    {
        $this->locked($booking, function (Booking $booking) use ($data, $user) {
            $unit = $data['category'] === 'discount' ? -(int) $data['unit_price'] : (int) $data['unit_price'];

            $booking->charges()->create(['unit_price' => $unit, 'amount' => $unit * $data['qty'], 'created_by' => $user->id] + $data);
            self::mustNotBeNegative($booking);
            $booking->log("Bill line added: {$data['description']}, LKR ".number_format($unit * $data['qty']));
        });
    }

    public function voidCharge(BookingCharge $charge, string $reason, User $user): void
    {
        $this->locked(Booking::findOrFail($charge->booking_id), function (Booking $booking) use ($charge, $reason, $user) {
            self::markVoid($booking->charges()->findOrFail($charge->id), $reason, $user);
            self::mustNotBeNegative($booking);
            $booking->log("Bill line voided: {$charge->description} ($reason)");
        });
    }

    public function voidPayment(Payment $payment, string $reason, User $user): void
    {
        $this->locked(Booking::findOrFail($payment->booking_id), function (Booking $booking) use ($payment, $reason, $user) {
            self::markVoid($booking->payments()->findOrFail($payment->id), $reason, $user);

            if ($booking->paid() < 0) {
                self::fail('void', 'Void the refund first: it would be more than the money received.');
            }

            $booking->log("Receipt {$payment->number()} voided ($reason)");
        });
    }

    public static function markVoid($row, string $reason, User $user): void
    {
        if ($row->voided_at) {
            self::fail('void', 'This entry is already void.');
        }

        $row->update(['voided_at' => now(), 'voided_by' => $user->id, 'void_reason' => $reason]);
    }

    private function locked(Booking $booking, callable $work): mixed
    {
        return DB::transaction(fn () => $work(Booking::lockForUpdate()->findOrFail($booking->id)), attempts: 3);
    }

    private static function mustNotBeNegative(Booking $booking): void
    {
        if (($booking->bill() ?? 0) < 0) {
            self::fail('unit_price', 'Discounts cannot be more than the bill.');
        }
    }

    private static function fail(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
