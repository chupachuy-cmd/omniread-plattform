<?php

namespace App\Support;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class NumberSequence
{
    /**
     * Reserve the next gapless document number for the given type and year.
     */
    public function next(string $type, ?int $year = null): string
    {
        $year ??= (int) now()->format('Y');

        $number = DB::transaction(function () use ($type, $year): int {
            $sequence = DocumentSequence::query()
                ->where('type', $type)
                ->where('year', $year)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                DocumentSequence::query()->create([
                    'type' => $type,
                    'year' => $year,
                    'next_number' => 2,
                ]);

                return 1;
            }

            $current = $sequence->next_number;
            $sequence->increment('next_number');

            return $current;
        });

        $prefix = (string) config("billing.prefixes.{$type}", strtoupper($type));

        return sprintf('%s-%d-%06d', $prefix, $year, $number);
    }
}
