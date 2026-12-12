<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Renumber members to the association standard HIA-YYYY/NNN (e.g. HIA-2026/001).
 * HIAB2600001 becomes HIA-2026/001 and HIAS-2026-0001 becomes HIA-2026/001:
 * the year and order are kept. The old styles still work when typed into the
 * verification page or the forms, because they are converted on lookup.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('members')->whereNotNull('membership_number')->orderBy('id')->get(['id', 'membership_number'])
                ->each(function ($row) {
                    $new = null;
                    if (preg_match('/^HIAB(\d{2})(\d{5})$/', $row->membership_number, $m)) {
                        $new = sprintf('HIA-%04d/%03d', 2000 + (int) $m[1], (int) $m[2]);
                    } elseif (preg_match('/^HIAS-(\d{4})-(\d{1,5})$/', $row->membership_number, $m)) {
                        $new = sprintf('HIA-%04d/%03d', (int) $m[1], (int) $m[2]);
                    }
                    if ($new && ! DB::table('members')->where('membership_number', $new)->exists()) {
                        DB::table('members')->where('id', $row->id)->update(['membership_number' => $new]);
                    }
                });

            // Records that store a copy of the number.
            foreach (['online_payments', 'donations'] as $table) {
                if (! \Illuminate\Support\Facades\Schema::hasColumn($table, 'membership_number')) {
                    continue;
                }
                DB::table($table)->where('membership_number', 'like', 'HIAB%')->orderBy('id')->get(['id', 'membership_number'])
                    ->each(function ($row) use ($table) {
                        if (preg_match('/^HIAB(\d{2})(\d{5})$/', $row->membership_number, $m)) {
                            DB::table($table)->where('id', $row->id)->update([
                                'membership_number' => sprintf('HIA-%04d/%03d', 2000 + (int) $m[1], (int) $m[2]),
                            ]);
                        }
                    });
            }
        });
    }

    public function down(): void
    {
        DB::table('members')->where('membership_number', 'like', 'HIA-%')->orderBy('id')->get(['id', 'membership_number'])
            ->each(function ($row) {
                if (preg_match('#^HIA-20(\d{2})/(\d+)$#', $row->membership_number, $m)) {
                    DB::table('members')->where('id', $row->id)->update([
                        'membership_number' => 'HIAB' . $m[1] . str_pad($m[2], 5, '0', STR_PAD_LEFT),
                    ]);
                }
            });
    }
};
