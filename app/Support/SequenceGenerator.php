<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SequenceGenerator
{
    public function next(string $prefix, int $padding = 6): string
    {
        $prefix = strtoupper(trim($prefix));

        if ($prefix === '') {
            throw new InvalidArgumentException('Sequence prefix is required.');
        }

        return DB::transaction(function () use ($prefix, $padding): string {
            $row = DB::table('sequences')->where('prefix', $prefix)->lockForUpdate()->first();

            if (! $row) {
                DB::table('sequences')->insert([
                    'prefix' => $prefix,
                    'last_number' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $row = DB::table('sequences')->where('prefix', $prefix)->lockForUpdate()->first();
            }

            $next = ((int) $row->last_number) + 1;

            DB::table('sequences')->where('prefix', $prefix)->update([
                'last_number' => $next,
                'updated_at' => now(),
            ]);

            return $prefix.str_pad((string) $next, $padding, '0', STR_PAD_LEFT);
        }, 3);
    }
}
