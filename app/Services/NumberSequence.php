<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class NumberSequence
{
    /**
     * Next number for a series, taken under a row lock so two users cannot get the same one.
     * A new series starts after the records that already exist.
     */
    public static function next(string $key, int $alreadyIssued = 0): int
    {
        return DB::transaction(function () use ($key, $alreadyIssued): int {
            DB::table('number_sequences')->insertOrIgnore(['key' => $key, 'value' => $alreadyIssued]);

            $value = (int) DB::table('number_sequences')->where('key', $key)->lockForUpdate()->value('value') + 1;
            DB::table('number_sequences')->where('key', $key)->update(['value' => $value]);

            return $value;
        });
    }
}
