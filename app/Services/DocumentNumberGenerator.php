<?php

namespace App\Services;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumberGenerator
{
    /**
     * Issue the next document number for a period using a locked sequence row.
     */
    public function next(string $prefix, int $year, int $month): string
    {
        DB::table('document_sequences')->insertOrIgnore([
            'prefix' => $prefix,
            'year' => $year,
            'month' => $month,
            'last_sequence' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DocumentSequence::query()
            ->where('prefix', $prefix)
            ->where('year', $year)
            ->where('month', $month)
            ->lockForUpdate()
            ->firstOrFail();

        $next = $sequence->last_sequence + 1;
        $sequence->update(['last_sequence' => $next]);

        return sprintf('%s/%04d/%02d/%04d', $prefix, $year, $month, $next);
    }
}
