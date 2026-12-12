<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renumber members from HIAS-2026-0001 to HIAB2600001 (HIAB + 2-digit year +
 * 5-digit count). Year and order are kept, so 0001 stays first in its year.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('members')->where('membership_number', 'like', 'HIAS-%')->orderBy('id')
            ->each(function ($row) {
                if (preg_match('/^HIAS-\d{2}(\d{2})-(\d{1,5})$/', $row->membership_number, $m)) {
                    DB::table('members')->where('id', $row->id)->update([
                        'membership_number' => 'HIAB' . $m[1] . str_pad($m[2], 5, '0', STR_PAD_LEFT),
                    ]);
                }
            });
    }

    public function down(): void
    {
        DB::table('members')->where('membership_number', 'like', 'HIAB%')->orderBy('id')
            ->each(function ($row) {
                if (preg_match('/^HIAB(\d{2})(\d{5})$/', $row->membership_number, $m) && (int) $m[2] <= 9999) {
                    DB::table('members')->where('id', $row->id)->update([
                        'membership_number' => 'HIAS-20' . $m[1] . '-' . str_pad((int) $m[2], 4, '0', STR_PAD_LEFT),
                    ]);
                }
            });
    }
};
