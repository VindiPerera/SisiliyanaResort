<?php

namespace App\Support;

use Illuminate\Support\Str;

/** A receipt laid out in fixed-width lines, as shown on screen and printed from the browser. */
class Receipt
{
    /** Characters per line for each roll width. */
    public const PAPERS = [80 => 48, 58 => 32];

    /** @return string[] */
    public static function lines(array $data, int $cols): array
    {
        $resort = $data['resort'];
        $booking = $data['booking'];
        $double = str_repeat('=', $cols);
        $single = str_repeat('-', $cols);
        $money = fn ($v) => is_int($v) ? ($v < 0 ? '- ' : '').'LKR '.number_format(abs($v)) : (string) $v;

        $out = [$double];
        foreach ([$resort['name'], $resort['address'], "Tel: {$resort['phone']}"] as $text) {
            array_push($out, ...self::centre($text, $cols));
        }
        array_push($out, $double, '');

        $meta = [
            strtoupper($data['title']).($data['void'] ? ' - VOID' : ''),
            "No: {$data['number']}",
            "Date: {$data['date']}",
            "Booking: {$booking->reference}",
            "Customer: {$booking->name}",
            "Phone: {$booking->phone}",
            "Cashier: {$data['staff']}",
        ];
        foreach ($meta as $text) {
            array_push($out, ...self::centre($text, $cols));
        }
        array_push($out, '', $single);

        if ($data['lines']) {
            // Qty, price and total take 26 characters. On narrow paper they go under the name.
            $nameWidth = $cols - 26;
            $amounts = fn ($qty, $price, $total) => sprintf('%4s%11s%11s', $qty, $price, $total);
            $out[] = $nameWidth >= 10
                ? str_pad('Item', $nameWidth).$amounts('Qty', 'Price', 'Total')
                : 'Item'.str_pad($amounts('Qty', 'Price', 'Total'), $cols - 4, ' ', STR_PAD_LEFT);
            $out[] = $single;

            foreach ($data['lines'] as [$text, $qty, $unit, $amount]) {
                $name = self::wrap($text, $cols);
                $figures = $amounts($qty, number_format($unit), number_format($amount));
                if ($nameWidth >= 10 && count($name) === 1 && strlen($name[0]) <= $nameWidth) {
                    $out[] = str_pad($name[0], $nameWidth).$figures;
                } else {
                    array_push($out, ...$name);
                    $out[] = str_pad($figures, $cols, ' ', STR_PAD_LEFT);
                }
            }
        } else {
            array_push($out, ...self::wrap($data['description'], $cols));
        }
        $out[] = $single;

        // The first total is the headline figure and is boxed; the others follow it.
        $totals = array_values($data['totals']);
        [$label, $value] = array_shift($totals);
        $out[] = $double;
        array_push($out, ...self::row("$label:", $money($value), $cols));
        $out[] = $double;
        $out[] = '';
        foreach ($totals as [$label, $value]) {
            array_push($out, ...self::row("$label:", $money($value), $cols));
        }

        if ($data['payments']) {
            array_push($out, '', 'Payments', $single);
            foreach ($data['payments'] as [$text, $amount]) {
                array_push($out, ...self::row($text, $money($amount), $cols));
            }
        }

        if ($data['note']) {
            array_push($out, '', ...self::wrap($data['note'], $cols));
        }

        array_push($out, '', ...self::centre('Thank you for staying with us. Come again.', $cols));
        array_push($out, '', $double);

        return $out;
    }

    /** One byte a character, so the columns line up. What has no plain spelling shows as "?". */
    private static function ascii(string $text): string
    {
        $text = strtr($text, ['·' => '-', '—' => '-', '–' => '-']);

        return preg_replace_callback('/[^\x20-\x7e]/u', fn ($m) => Str::ascii($m[0]) ?: '?', $text);
    }

    /** @return string[] */
    private static function wrap(string $text, int $cols): array
    {
        return explode("\n", wordwrap(self::ascii($text), $cols, "\n", true));
    }

    /** @return string[] */
    private static function centre(string $text, int $cols): array
    {
        return array_map(fn ($line) => str_repeat(' ', intdiv($cols - strlen($line), 2)).$line, self::wrap($text, $cols));
    }

    /** A label on the left and a figure on the right. @return string[] */
    private static function row(string $label, string $value, int $cols): array
    {
        $value = self::ascii($value);
        $lines = self::wrap($label, $cols);
        $last = array_pop($lines);

        if (strlen($last) + strlen($value) < $cols) {
            $lines[] = str_pad($last, $cols - strlen($value)).$value;
        } else {
            array_push($lines, $last, str_pad($value, $cols, ' ', STR_PAD_LEFT));
        }

        return $lines;
    }
}
