<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * A receipt laid out in the printer's own characters: the same lines are shown on screen
 * and sent to the printer as ESC/POS, so the printer draws them with its built-in font.
 */
class Receipt
{
    /** Characters per line and printable dots for each roll width, in the printer's Font A. */
    public const PAPERS = [80 => ['cols' => 48, 'dots' => 576], 58 => ['cols' => 32, 'dots' => 384]];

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

    /** The bytes to send to the printer: logo, text, the document number as a barcode, then cut. */
    public static function escpos(array $data, int $width): string
    {
        ['cols' => $cols, 'dots' => $dots] = self::PAPERS[$width];

        return "\x1b@" // reset
            ."\x1bt\x00"
            .self::logo(public_path('images/logo.png'), 240)
            ."\x1ba\x00".implode("\n", self::lines($data, $cols))."\n"
            .self::barcode($data['number'], $dots)
            ."\x1dV\x41\x03"; // feed to the cutter and cut
    }

    /** Code 128, drawn by the printer. Left out if it would not fit across the paper. */
    private static function barcode(string $value, int $dots): string
    {
        $value = self::ascii($value);
        if ((11 * (strlen($value) + 2) + 13) * 2 > $dots) {
            return '';
        }
        $data = '{B'.str_replace('{', '{{', $value);

        return "\x1ba\x01\x1dh\x46\x1dw\x02\x1dH\x00\x1dk\x49".chr(strlen($data)).$data."\n";
    }

    /** The logo is gold on black: its bright parts are printed, so the paper stays white around them. */
    private static function logo(string $path, int $size): string
    {
        if (! function_exists('imagecreatefrompng') || ! is_file($path)) {
            return '';
        }

        $source = imagecreatefrompng($path);
        $height = (int) round($size * imagesy($source) / imagesx($source));
        $image = imagecreatetruecolor($size, $height); // starts black, so transparency stays unprinted
        imagecopyresampled($image, $source, 0, 0, 0, 0, $size, $height, imagesx($source), imagesy($source));

        $raster = '';
        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $size; $x += 8) {
                $byte = 0;
                for ($bit = 0; $bit < 8 && $x + $bit < $size; $bit++) {
                    $rgb = imagecolorat($image, $x + $bit, $y);
                    $light = 0.299 * ($rgb >> 16 & 255) + 0.587 * ($rgb >> 8 & 255) + 0.114 * ($rgb & 255);
                    if ($light > 80) {
                        $byte |= 0x80 >> $bit;
                    }
                }
                $raster .= chr($byte);
            }
        }

        return "\x1ba\x01\x1dv0\x00".pack('vv', intdiv($size + 7, 8), $height).$raster."\n";
    }

    /** The printer's font has no Unicode. Anything it cannot draw prints as "?" rather than vanishing. */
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
