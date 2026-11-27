<?php

namespace App\Support;

class Money
{
    public static function format(int|float|string|null $amount, bool $withSymbol = true): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = self::indianGroup(number_format(abs($value), 2, '.', ''));

        if ($value < 0) {
            $formatted = '-'.$formatted;
        }

        return $withSymbol ? '₹'.$formatted : $formatted;
    }

    private static function indianGroup(string $number): string
    {
        [$integer, $decimal] = array_pad(explode('.', $number, 2), 2, '00');

        $lastThree = substr($integer, -3);
        $rest = substr($integer, 0, -3);

        if ($rest !== '' && $rest !== false) {
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $integer = $rest.','.$lastThree;
        } else {
            $integer = $lastThree;
        }

        return $integer.'.'.$decimal;
    }
}
