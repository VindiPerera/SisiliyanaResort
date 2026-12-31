<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Billing;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Expense;
use App\Models\Payment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The money across all bookings. Cash basis: a figure counts on the day it was paid. */
class AccountsController extends Controller
{
    private const SIGNED = "case when kind = 'refund' then -amount else amount end";

    public function billing(): Response
    {
        $bill = Booking::BILL_SQL;
        $paid = Booking::PAID_SQL;

        // An active booking with no price has no balance yet.
        $priced = fn () => Booking::where(fn ($q) => $q->whereNotNull('total')->orWhereIn('status', Booking::CALLED_OFF));
        // An unconfirmed request owes nothing until money has been taken on it.
        $owing = fn () => $priced()->where(fn ($q) => $q->where('status', '!=', 'pending')->orWhereRaw("$paid > 0"))->whereRaw("$bill > $paid");
        $refunds = fn () => $priced()->whereRaw("$paid > $bill");

        $list = fn ($query) => $query->select('bookings.*')->selectRaw("$bill as bill, $paid as paid")->orderBy('date')->limit(200)->get()
            ->map(fn (Booking $b) => [...$b->only('id', 'reference', 'name', 'phone', 'status'), 'date' => $b->date->toDateString(), 'bill' => (int) $b->bill, 'paid' => (int) $b->paid]);

        return Inertia::render('Admin/Billing', [
            'stats' => [
                'Collected today' => (int) Payment::whereNull('voided_at')->whereDate('paid_on', today())->sum(DB::raw(self::SIGNED)),
                'Outstanding' => (int) $owing()->sum(DB::raw("$bill - $paid")),
                'Deposits for coming bookings' => (int) Booking::whereIn('status', ['pending', 'confirmed'])->sum(DB::raw($paid)),
                'Refunds due' => (int) $refunds()->sum(DB::raw("$paid - $bill")),
            ],
            'owing' => $list($owing()),
            'refunds' => $list($refunds()),
            'recent' => Payment::with('booking:id,reference,name')->latest('id')->limit(30)->get()->map(fn (Payment $p) => [
                ...$p->only('id', 'kind', 'method', 'amount', 'booking_id'),
                'number' => $p->number(), 'paid_on' => $p->paid_on->toDateString(), 'voided' => $p->voided_at !== null,
                'reference' => $p->booking->reference, 'name' => $p->booking->name,
            ]),
            'methods' => config('billing.methods'),
        ]);
    }

    public function expenses(Request $request): Response
    {
        [$from, $to] = $this->range($request);

        return Inertia::render('Admin/Expenses', [
            'from' => $from,
            'to' => $to,
            'expenses' => Expense::whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to)->latest('spent_on')->latest('id')->get()
                ->map(fn (Expense $e) => [...$e->only('id', 'category', 'description', 'method', 'amount', 'reference', 'void_reason'), 'spent_on' => $e->spent_on->toDateString(), 'voided' => $e->voided_at !== null]),
            'categories' => config('billing.expense_categories'),
            'methods' => config('billing.methods'),
        ]);
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        Expense::create($request->validate([
            'spent_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category' => ['required', 'in:'.implode(',', config('billing.expense_categories'))],
            'description' => ['required', 'string', 'max:150'],
            'method' => ['required', 'in:'.implode(',', array_keys(config('billing.methods')))],
            'amount' => ['required', 'integer', 'between:1,1000000000'],
            'reference' => ['nullable', 'string', 'max:80'],
        ]) + ['created_by' => $request->user()->id]);

        return back()->with('success', 'Expense saved.');
    }

    public function voidExpense(Request $request, Expense $expense): RedirectResponse
    {
        abort_unless($request->user()->role->managesPrices(), 403);
        Billing::markVoid($expense, $request->validate(['reason' => ['required', 'string', 'max:200']])['reason'], $request->user());

        return back()->with('success', 'Expense voided.');
    }

    public function reports(Request $request): Response
    {
        [$from, $to] = $this->range($request);
        $payments = fn () => Payment::whereNull('voided_at')->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to);
        $expenses = fn () => Expense::whereNull('voided_at')->whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to);
        $sum = DB::raw('sum('.self::SIGNED.') as total');

        $in = $payments()->groupBy('method')->select('method', $sum)->pluck('total', 'method')->map(fn ($v) => (int) $v);
        $out = $expenses()->groupBy('method')->selectRaw('method, sum(amount) as total')->pluck('total', 'method')->map(fn ($v) => (int) $v);

        return Inertia::render('Admin/Reports', [
            'from' => $from,
            'to' => $to,
            'received' => $in->sum(),
            'spent' => $out->sum(),
            'byMethod' => collect(config('billing.methods'))->map(fn ($label, $key) => [$label, $in->get($key, 0), $out->get($key, 0)])->values(),
            'byType' => $payments()->join('bookings', 'bookings.id', '=', 'payments.booking_id')->groupBy('bookings.type')
                ->select('bookings.type', DB::raw("sum(case when payments.kind = 'refund' then -payments.amount else payments.amount end) as total"))
                ->pluck('total', 'type')->map(fn ($v) => (int) $v),
            'byCategory' => $expenses()->groupBy('category')->selectRaw('category, sum(amount) as total')->pluck('total', 'category')->map(fn ($v) => (int) $v),
            'byDay' => $payments()->groupBy('paid_on')->select('paid_on', $sum)->orderBy('paid_on')->get()->map(fn ($r) => [$r->paid_on->toDateString(), (int) $r->total]),
        ]);
    }

    /** Spreadsheet downloads for the accountant. Voided rows are listed and marked, not hidden. */
    public function export(Request $request, string $export): StreamedResponse
    {
        [$from, $to] = $this->range($request);

        [$head, $rows] = $export === 'payments'
            ? [
                ['Number', 'Date', 'Booking', 'Guest', 'Type', 'Method', 'Amount LKR', 'Reference', 'Received by', 'Void reason'],
                Payment::with('booking', 'receiver')->whereDate('paid_on', '>=', $from)->whereDate('paid_on', '<=', $to)->orderBy('id')->get()
                    ->map(fn (Payment $p) => [$p->number(), $p->paid_on->toDateString(), $p->booking->reference, $p->booking->name, $p->booking->type, $p->method, $p->kind === 'refund' ? -$p->amount : $p->amount, $p->reference, $p->receiver->name, $p->void_reason]),
            ]
            : [
                ['Date', 'Category', 'Description', 'Method', 'Amount LKR', 'Reference', 'Void reason'],
                Expense::whereDate('spent_on', '>=', $from)->whereDate('spent_on', '<=', $to)->orderBy('spent_on')->get()
                    ->map(fn (Expense $e) => [$e->spent_on->toDateString(), $e->category, $e->description, $e->method, $e->amount, $e->reference, $e->void_reason]),
            ];

        return response()->streamDownload(function () use ($head, $rows) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // so Excel reads Sinhala and Tamil names
            fputcsv($file, $head, escape: '');
            foreach ($rows as $row) {
                // Typed text starting like a formula must stay text in a spreadsheet.
                fputcsv($file, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@\t\r]/', $v) ? "'$v" : $v, $row), escape: '');
            }
            fclose($file);
        }, "$export-$from-to-$to.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** This month unless told otherwise. */
    private function range(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d']]);

        return [$request->query('from') ?: today()->startOfMonth()->toDateString(), $request->query('to') ?: today()->toDateString()];
    }
}
